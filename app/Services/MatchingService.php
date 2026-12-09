<?php

namespace App\Services;

use App\Enums\RoutineType;
use App\Enums\UserGender;
use App\Models\Routine;
use App\Models\User;
use Illuminate\Support\Collection;

class MatchingService
{
    private readonly RoadRoutingService $roadRoutingService;

    public function __construct(
        private readonly CostSplitService $costSplitService,
        private readonly PrivacyMaskService $privacyMaskService,
        ?RoadRoutingService $roadRoutingService = null,
    ) {
        $this->roadRoutingService = $roadRoutingService ?? new RoadRoutingService;
    }

    /**
     * Finds compatible routines along the entire driver trajectory corridor
     * (using the driver's detour_radius_km) and the passenger's exclusive time tolerance.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function findMatchesForRoutine(
        Routine $sourceRoutine,
        User $viewer,
        ?float $maxOriginRadiusKm = null,
        ?float $maxDestinationRadiusKm = null,
        ?bool $womenOnly = null
    ): Collection {
        $originRadius = min(
            (float) config('wego.detour.max_km', 50.0),
            max(0.5, $maxOriginRadiusKm ?? (float) config('wego.matching.default_origin_radius_km', 5.0))
        );
        $destRadius = min(
            (float) config('wego.detour.max_km', 50.0),
            max(0.5, $maxDestinationRadiusKm ?? (float) config('wego.matching.default_destination_radius_km', 5.0))
        );

        $sourceDays = $sourceRoutine->days_of_week ?? [];
        if ($sourceDays === []) {
            return collect();
        }

        $oppositeRole = $sourceRoutine->role_in_routine->opposite();
        $sourceTime = substr((string) $sourceRoutine->departure_time, 0, 8);
        $daysJson = json_encode(array_values($sourceDays), JSON_THROW_ON_ERROR);

        $query = Routine::query()
            ->with(['user', 'vehicle'])
            ->where('routines.is_active', true)
            ->where('routines.user_id', '!=', $sourceRoutine->user_id)
            ->where('routines.role_in_routine', $oppositeRole->value)
            ->whereRaw('JSON_OVERLAPS(routines.days_of_week, CAST(? AS JSON))', [$daysJson]);

        if ($sourceRoutine->role_in_routine === RoutineType::PASSENGER) {
            $applyWomenOnly = ($womenOnly ?? (bool) $sourceRoutine->women_only) && $viewer->canUseWomenOnlyFilter();
            if ($applyWomenOnly) {
                $query->whereHas('user', fn ($q) => $q->where('gender', UserGender::FEMALE->value));
            }

            // Passenger searching for drivers: passenger's own time tolerance applies exclusively
            $passengerTolerance = max(0, (int) $sourceRoutine->time_tolerance_minutes);
            $query->whereRaw(
                'ABS(TIME_TO_SEC(routines.departure_time) - TIME_TO_SEC(?)) <= (? * 60)',
                [$sourceTime, $passengerTolerance]
            );

            // SQL corridor envelope pre-filter: driver's route envelope + detour_radius_km must contain both passenger points
            $cosLat = max(0.1, cos(deg2rad((float) $sourceRoutine->origin_lat)));
            $latMarginExpr = '((GREATEST(COALESCE(routines.detour_radius_km, 0), 0.5) / 111.045) + 0.05)';
            $lngMarginExpr = sprintf(
                '((GREATEST(COALESCE(routines.detour_radius_km, 0), 0.5) / %.4f) + 0.05)',
                111.045 * $cosLat
            );

            $query
                ->whereRaw("LEAST(routines.origin_lat, routines.destination_lat) - {$latMarginExpr} <= ?", [(float) $sourceRoutine->origin_lat])
                ->whereRaw("GREATEST(routines.origin_lat, routines.destination_lat) + {$latMarginExpr} >= ?", [(float) $sourceRoutine->origin_lat])
                ->whereRaw("LEAST(routines.origin_lng, routines.destination_lng) - {$lngMarginExpr} <= ?", [(float) $sourceRoutine->origin_lng])
                ->whereRaw("GREATEST(routines.origin_lng, routines.destination_lng) + {$lngMarginExpr} >= ?", [(float) $sourceRoutine->origin_lng])
                ->whereRaw("LEAST(routines.origin_lat, routines.destination_lat) - {$latMarginExpr} <= ?", [(float) $sourceRoutine->destination_lat])
                ->whereRaw("GREATEST(routines.origin_lat, routines.destination_lat) + {$latMarginExpr} >= ?", [(float) $sourceRoutine->destination_lat])
                ->whereRaw("LEAST(routines.origin_lng, routines.destination_lng) - {$lngMarginExpr} <= ?", [(float) $sourceRoutine->destination_lng])
                ->whereRaw("GREATEST(routines.origin_lng, routines.destination_lng) + {$lngMarginExpr} >= ?", [(float) $sourceRoutine->destination_lng]);
        } else {
            // Driver searching for passengers: candidate passenger's time tolerance applies exclusively
            $query->whereRaw(
                'ABS(TIME_TO_SEC(routines.departure_time) - TIME_TO_SEC(?)) <= (routines.time_tolerance_minutes * 60)',
                [$sourceTime]
            );

            // Driver's own trajectory envelope expanded by detour_radius_km must contain passenger's origin and destination
            $driverDetourKm = max(0.5, (float) ($sourceRoutine->detour_radius_km ?? 0.0));
            $envelope = $this->corridorEnvelope(
                (float) $sourceRoutine->origin_lat,
                (float) $sourceRoutine->origin_lng,
                (float) $sourceRoutine->destination_lat,
                (float) $sourceRoutine->destination_lng,
                $driverDetourKm
            );

            $query
                ->whereBetween('routines.origin_lat', [$envelope['min_lat'], $envelope['max_lat']])
                ->whereBetween('routines.origin_lng', [$envelope['min_lng'], $envelope['max_lng']])
                ->whereBetween('routines.destination_lat', [$envelope['min_lat'], $envelope['max_lat']])
                ->whereBetween('routines.destination_lng', [$envelope['min_lng'], $envelope['max_lng']]);
        }

        $candidates = $query->get();

        return $candidates
            ->map(function (Routine $candidate) use ($sourceRoutine, $viewer, $originRadius, $destRadius): ?array {
                $evaluation = $this->evaluatePair(
                    $sourceRoutine->role_in_routine === RoutineType::DRIVER ? $sourceRoutine : $candidate,
                    $sourceRoutine->role_in_routine === RoutineType::PASSENGER ? $sourceRoutine : $candidate,
                    $originRadius,
                    $destRadius,
                );

                if (! $evaluation['compatible']) {
                    return null;
                }

                $revealExact = $this->privacyMaskService->canRevealExact($candidate, $viewer);

                return [
                    'source_routine_id' => $sourceRoutine->id,
                    'candidate_routine' => $this->privacyMaskService->presentRoutine($candidate, $viewer, $revealExact),
                    'driver_routine_id' => $evaluation['driver_routine_id'],
                    'passenger_routine_id' => $evaluation['passenger_routine_id'],
                    'common_days' => $evaluation['common_days'],
                    'origin_distance_km' => $evaluation['origin_distance_km'],
                    'destination_distance_km' => $evaluation['destination_distance_km'],
                    'pickup_detour_km' => $evaluation['pickup_detour_km'],
                    'dropoff_detour_km' => $evaluation['dropoff_detour_km'],
                    'driver_detour_radius_km' => $evaluation['driver_detour_radius_km'],
                    'within_driver_detour' => $evaluation['within_driver_detour'],
                    'time_diff_minutes' => $evaluation['time_diff_minutes'],
                    'available_seats' => $evaluation['available_seats'],
                    'compatibility_score' => $evaluation['compatibility_score'],
                    'suggested_meeting_point' => $evaluation['suggested_meeting_point'],
                    'cost_split' => $evaluation['cost_split'],
                ];
            })
            ->filter()
            ->sortByDesc('compatibility_score')
            ->values();
    }

    /**
     * Finds compatible active driver routines for ad-hoc origin/destination coordinates
     * along the driver's entire route corridor (respecting each driver's detour_radius_km).
     *
     * @param  list<string>|null  $days
     * @return Collection<int, array<string, mixed>>
     */
    public function findMatchesForCoordinates(
        User $viewer,
        float $originLat,
        float $originLng,
        float $destinationLat,
        float $destinationLng,
        ?string $departureTime = null,
        ?int $timeToleranceMinutes = null,
        ?array $days = null,
        bool $womenOnly = false,
    ): Collection {
        $cosLat = max(0.1, cos(deg2rad($originLat)));
        $latMarginExpr = '((GREATEST(COALESCE(routines.detour_radius_km, 0), 0.5) / 111.045) + 0.05)';
        $lngMarginExpr = sprintf(
            '((GREATEST(COALESCE(routines.detour_radius_km, 0), 0.5) / %.4f) + 0.05)',
            111.045 * $cosLat
        );

        $query = Routine::query()
            ->with(['user', 'vehicle'])
            ->where('routines.is_active', true)
            ->where('routines.user_id', '!=', $viewer->id)
            ->where('routines.role_in_routine', RoutineType::DRIVER->value)
            ->whereRaw("LEAST(routines.origin_lat, routines.destination_lat) - {$latMarginExpr} <= ?", [$originLat])
            ->whereRaw("GREATEST(routines.origin_lat, routines.destination_lat) + {$latMarginExpr} >= ?", [$originLat])
            ->whereRaw("LEAST(routines.origin_lng, routines.destination_lng) - {$lngMarginExpr} <= ?", [$originLng])
            ->whereRaw("GREATEST(routines.origin_lng, routines.destination_lng) + {$lngMarginExpr} >= ?", [$originLng])
            ->whereRaw("LEAST(routines.origin_lat, routines.destination_lat) - {$latMarginExpr} <= ?", [$destinationLat])
            ->whereRaw("GREATEST(routines.origin_lat, routines.destination_lat) + {$latMarginExpr} >= ?", [$destinationLat])
            ->whereRaw("LEAST(routines.origin_lng, routines.destination_lng) - {$lngMarginExpr} <= ?", [$destinationLng])
            ->whereRaw("GREATEST(routines.origin_lng, routines.destination_lng) + {$lngMarginExpr} >= ?", [$destinationLng]);

        $filterDays = is_array($days) && $days !== [] ? array_values(array_unique($days)) : null;
        if ($filterDays !== null) {
            $daysJson = json_encode($filterDays, JSON_THROW_ON_ERROR);
            $query->whereRaw('JSON_OVERLAPS(routines.days_of_week, CAST(? AS JSON))', [$daysJson]);
        }

        if ($womenOnly && $viewer->canUseWomenOnlyFilter()) {
            $query->whereHas('user', fn ($q) => $q->where('gender', UserGender::FEMALE->value));
        }

        $passengerMinutes = $departureTime !== null ? $this->parseMinutes($departureTime) : null;
        $passengerTolerance = $timeToleranceMinutes !== null ? max(0, $timeToleranceMinutes) : null;

        return $query
            ->get()
            ->map(function (Routine $candidate) use (
                $viewer,
                $originLat,
                $originLng,
                $destinationLat,
                $destinationLng,
                $filterDays,
                $passengerMinutes,
                $passengerTolerance
            ): ?array {
                $effectiveDays = $filterDays !== null
                    ? array_values(array_intersect($candidate->days_of_week ?? [], $filterDays))
                    : ($candidate->days_of_week ?? []);

                if ($filterDays !== null && $effectiveDays === []) {
                    return null;
                }

                $availableSeats = $candidate->availableSeats($effectiveDays ?: null);
                if ($availableSeats < 1) {
                    return null;
                }

                $timeDiffMinutes = 0;
                if ($passengerMinutes !== null && $passengerTolerance !== null) {
                    $timeDiffMinutes = abs($candidate->departureMinutes() - $passengerMinutes);
                    if ($timeDiffMinutes > $passengerTolerance) {
                        return null;
                    }
                }

                $driverDetourKm = (float) ($candidate->detour_radius_km ?? 0.0);
                $corridorLimitKm = $driverDetourKm > 0.0 ? $driverDetourKm : 0.5;

                $corridor = $this->roadRoutingService->evaluateCorridor(
                    driverRoutine: $candidate,
                    pickupLat: $originLat,
                    pickupLng: $originLng,
                    dropoffLat: $destinationLat,
                    dropoffLng: $destinationLng,
                    maxAllowedCorridorKm: $corridorLimitKm,
                );

                if (! $corridor['compatible']) {
                    return null;
                }

                $segment = $this->roadRoutingService->resolveSharedSegment(
                    driverOriginLat: (float) $candidate->origin_lat,
                    driverOriginLng: (float) $candidate->origin_lng,
                    driverDestLat: (float) $candidate->destination_lat,
                    driverDestLng: (float) $candidate->destination_lng,
                    boardingLat: $originLat,
                    boardingLng: $originLng,
                    dropoffLat: $destinationLat,
                    dropoffLng: $destinationLng,
                );

                $costSplit = $this->costSplitService->calculatePassengerCharge(
                    sharedDistanceKm: $segment['shared_distance_km'],
                    driverRouteDistanceKm: $segment['driver_route_distance_km'],
                    distanceSource: $segment['source'],
                    daysPerWeek: max(1, count($effectiveDays ?: ['mon'])),
                );

                $pickupScore = max(0.0, 1.0 - ($corridor['pickup_detour_km'] / max(0.5, $corridorLimitKm)));
                $dropoffScore = max(0.0, 1.0 - ($corridor['dropoff_detour_km'] / max(0.5, $corridorLimitKm)));
                $timeScore = ($passengerTolerance !== null && $passengerTolerance > 0)
                    ? max(0.0, 1.0 - ($timeDiffMinutes / $passengerTolerance))
                    : 1.0;

                $score = (int) round(($pickupScore * 40) + ($dropoffScore * 40) + ($timeScore * 20));

                return [
                    'candidate_routine' => $this->privacyMaskService->presentRoutine($candidate, $viewer, revealExact: false),
                    'pickup_detour_km' => $corridor['pickup_detour_km'],
                    'dropoff_detour_km' => $corridor['dropoff_detour_km'],
                    'driver_detour_radius_km' => $driverDetourKm,
                    'within_driver_detour' => true,
                    'time_diff_minutes' => $timeDiffMinutes,
                    'available_seats' => $availableSeats,
                    'compatibility_score' => $score,
                    'suggested_meeting_point' => [
                        'label' => 'Ponto sugerido no corredor da rota',
                        'lat' => $corridor['suggested_meeting_lat'],
                        'lng' => $corridor['suggested_meeting_lng'],
                    ],
                    'cost_split' => $costSplit,
                ];
            })
            ->filter()
            ->sortBy([
                ['compatibility_score', 'desc'],
                static fn (array $item): float => $item['pickup_detour_km'] + $item['dropoff_detour_km'],
            ])
            ->values();
    }

    /**
     * Evaluates compatibility between a driver routine and a passenger routine.
     * Uses corridor matching along the entire driver route (within driver's detour_radius_km)
     * and the passenger's exclusive time tolerance.
     *
     * @param  list<string>|null  $requestedDays
     * @return array<string, mixed>
     */
    public function evaluatePair(
        Routine $driverRoutine,
        Routine $passengerRoutine,
        float $maxOriginRadiusKm = 5.0,
        float $maxDestinationRadiusKm = 5.0,
        ?array $requestedDays = null
    ): array {
        $reasons = [];

        if ($driverRoutine->role_in_routine !== RoutineType::DRIVER) {
            $reasons[] = 'A rotina informada como motorista não oferece carona.';
        }

        if ($passengerRoutine->role_in_routine !== RoutineType::PASSENGER) {
            $reasons[] = 'A rotina informada como passageiro não busca carona.';
        }

        if ($driverRoutine->user_id === $passengerRoutine->user_id) {
            $reasons[] = 'Não é possível combinar duas rotinas do mesmo usuário.';
        }

        if (! $driverRoutine->is_active || ! $passengerRoutine->is_active) {
            $reasons[] = 'Ambas as rotinas precisam estar ativas.';
        }

        $driverRoutine->loadMissing('user');
        if ($passengerRoutine->women_only && $driverRoutine->user?->gender !== UserGender::FEMALE) {
            $reasons[] = 'Esta rotina aceita apenas caronas com motoristas mulheres.';
        }

        $commonDays = array_values(array_intersect(
            $driverRoutine->days_of_week ?? [],
            $passengerRoutine->days_of_week ?? []
        ));

        if ($commonDays === []) {
            $reasons[] = 'Não há dias da semana em comum entre as rotinas.';
        }

        $effectiveDays = $requestedDays !== null ? array_values(array_unique($requestedDays)) : $commonDays;
        if ($requestedDays !== null) {
            $invalidDays = array_diff($effectiveDays, $commonDays);
            if ($effectiveDays === [] || $invalidDays !== []) {
                $reasons[] = 'Os dias selecionados precisam estar presentes em ambas as rotinas.';
            }
        }

        // Corridor evaluation along the driver's entire route respecting driver's detour_radius_km
        $driverDetourKm = (float) ($driverRoutine->detour_radius_km ?? 0.0);
        $corridorLimitKm = $driverDetourKm > 0.0
            ? $driverDetourKm
            : min(0.5, max(0.1, $maxOriginRadiusKm));

        $corridor = $this->roadRoutingService->evaluateCorridor(
            driverRoutine: $driverRoutine,
            pickupLat: (float) $passengerRoutine->origin_lat,
            pickupLng: (float) $passengerRoutine->origin_lng,
            dropoffLat: (float) $passengerRoutine->destination_lat,
            dropoffLng: (float) $passengerRoutine->destination_lng,
            maxAllowedCorridorKm: $corridorLimitKm,
        );

        $pickupDetourKm = $corridor['pickup_detour_km'];
        $dropoffDetourKm = $corridor['dropoff_detour_km'];

        if ($pickupDetourKm > $corridorLimitKm) {
            $reasons[] = sprintf(
                'Embarque fora do raio de desvio do motorista (%.1f km > %.1f km).',
                $pickupDetourKm,
                $corridorLimitKm
            );
        }

        if ($dropoffDetourKm > $corridorLimitKm) {
            $reasons[] = sprintf(
                'Desembarque fora do raio de desvio do motorista (%.1f km > %.1f km).',
                $dropoffDetourKm,
                $corridorLimitKm
            );
        }

        if (! $corridor['direction_valid']) {
            $reasons[] = 'O trajeto do passageiro não acompanha o mesmo sentido da rota do motorista.';
        }

        // Exclusive passenger time tolerance (drivers have fixed departure time)
        $timeDiffMinutes = abs($driverRoutine->departureMinutes() - $passengerRoutine->departureMinutes());
        $passengerTolerance = max(0, (int) $passengerRoutine->time_tolerance_minutes);

        if ($timeDiffMinutes > $passengerTolerance) {
            $reasons[] = sprintf(
                'Horários fora da tolerância do passageiro (%d min > %d min).',
                $timeDiffMinutes,
                $passengerTolerance
            );
        }

        $availableSeats = $driverRoutine->availableSeats($effectiveDays ?: $commonDays);
        if ($availableSeats < 1) {
            $reasons[] = 'Não há vagas disponíveis nos dias selecionados.';
        }

        // Compute normalized compatibility score (0..100)
        $originScore = max(0.0, 1.0 - ($pickupDetourKm / max(0.5, $corridorLimitKm)));
        $destScore = max(0.0, 1.0 - ($dropoffDetourKm / max(0.5, $corridorLimitKm)));
        $timeScore = $passengerTolerance > 0
            ? max(0.0, 1.0 - ($timeDiffMinutes / $passengerTolerance))
            : ($timeDiffMinutes === 0 ? 1.0 : 0.0);
        $maxDays = max(1, count($passengerRoutine->days_of_week ?? []));
        $daysScore = min(1.0, count($commonDays) / $maxDays);

        $score = (int) round(
            ($originScore * 35)
            + ($destScore * 35)
            + ($timeScore * 15)
            + ($daysScore * 15)
        );

        // Suggested public meeting point along the driver's corridor (LGPD-safe label)
        $meetingLat = $corridor['suggested_meeting_lat'];
        $meetingLng = $corridor['suggested_meeting_lng'];

        $costSplit = $this->costSplitService->estimateForPair(
            $driverRoutine,
            $passengerRoutine,
            $effectiveDays ?: ['mon']
        );

        $withinDriverDetour = $pickupDetourKm <= $corridorLimitKm
            && $dropoffDetourKm <= $corridorLimitKm
            && $corridor['direction_valid'];

        return [
            'compatible' => $reasons === [],
            'reasons' => $reasons,
            'driver_routine_id' => $driverRoutine->id,
            'passenger_routine_id' => $passengerRoutine->id,
            'common_days' => $commonDays,
            'origin_distance_km' => $pickupDetourKm,
            'destination_distance_km' => $dropoffDetourKm,
            'pickup_detour_km' => $pickupDetourKm,
            'dropoff_detour_km' => $dropoffDetourKm,
            'driver_detour_radius_km' => $driverDetourKm,
            'within_driver_detour' => $withinDriverDetour,
            'time_diff_minutes' => $timeDiffMinutes,
            'combined_tolerance_minutes' => $passengerTolerance,
            'available_seats' => $availableSeats,
            'compatibility_score' => $score,
            'suggested_meeting_point' => [
                'label' => 'Ponto sugerido próximo a '.$this->privacyMaskService->maskAddressLabel($passengerRoutine->origin_label),
                'lat' => $meetingLat,
                'lng' => $meetingLng,
            ],
            'cost_split' => $costSplit,
        ];
    }

    /**
     * Computes geographic bounding envelope around a route segment expanded by detour radius.
     *
     * @return array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}
     */
    private function corridorEnvelope(
        float $originLat,
        float $originLng,
        float $destLat,
        float $destLng,
        float $radiusKm
    ): array {
        $midLat = ($originLat + $destLat) / 2.0;
        $latDelta = ($radiusKm / 111.045) + 0.05;
        $lngDelta = ($radiusKm / (111.045 * max(0.1, cos(deg2rad($midLat))))) + 0.05;

        return [
            'min_lat' => min($originLat, $destLat) - $latDelta,
            'max_lat' => max($originLat, $destLat) + $latDelta,
            'min_lng' => min($originLng, $destLng) - $lngDelta,
            'max_lng' => max($originLng, $destLng) + $lngDelta,
        ];
    }

    private function parseMinutes(string $timeStr): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', substr($timeStr, 0, 5)));

        return ($hours * 60) + $minutes;
    }
}
