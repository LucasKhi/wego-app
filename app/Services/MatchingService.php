<?php

namespace App\Services;

use App\Enums\RoutineType;
use App\Models\Routine;
use App\Models\User;
use Illuminate\Support\Collection;

class MatchingService
{
    public function __construct(
        private readonly CostSplitService $costSplitService,
        private readonly PrivacyMaskService $privacyMaskService,
    ) {}

    /**
     * Finds compatible routines in MySQL using bounding-box pre-filter, SQL Haversine
     * distance, MySQL 8 JSON_OVERLAPS for weekdays, ± tolerance departure window,
     * and server-side seat availability verification.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function findMatchesForRoutine(
        Routine $sourceRoutine,
        User $viewer,
        ?float $maxOriginRadiusKm = null,
        ?float $maxDestinationRadiusKm = null
    ): Collection {
        $originRadius = min(
            (float) config('wego.matching.max_radius_km', 15.0),
            max(0.5, $maxOriginRadiusKm ?? (float) config('wego.matching.default_origin_radius_km', 5.0))
        );
        $destRadius = min(
            (float) config('wego.matching.max_radius_km', 15.0),
            max(0.5, $maxDestinationRadiusKm ?? (float) config('wego.matching.default_destination_radius_km', 5.0))
        );

        $sourceDays = $sourceRoutine->days_of_week ?? [];
        if ($sourceDays === []) {
            return collect();
        }

        $originBox = $this->boundingBox($sourceRoutine->origin_lat, $sourceRoutine->origin_lng, $originRadius);
        $destBox = $this->boundingBox($sourceRoutine->destination_lat, $sourceRoutine->destination_lng, $destRadius);

        $oppositeRole = $sourceRoutine->role_in_routine->opposite();
        $sourceTime = substr((string) $sourceRoutine->departure_time, 0, 8);
        $sourceTolerance = $sourceRoutine->time_tolerance_minutes;
        $daysJson = json_encode(array_values($sourceDays), JSON_THROW_ON_ERROR);

        $haversineOrigin = '(6371 * ACOS(LEAST(1.0, GREATEST(-1.0, '
            .'COS(RADIANS(?)) * COS(RADIANS(origin_lat)) * COS(RADIANS(origin_lng) - RADIANS(?)) '
            .'+ SIN(RADIANS(?)) * SIN(RADIANS(origin_lat))))))';

        $haversineDest = '(6371 * ACOS(LEAST(1.0, GREATEST(-1.0, '
            .'COS(RADIANS(?)) * COS(RADIANS(destination_lat)) * COS(RADIANS(destination_lng) - RADIANS(?)) '
            .'+ SIN(RADIANS(?)) * SIN(RADIANS(destination_lat))))))';

        $candidates = Routine::query()
            ->with(['user', 'vehicle'])
            ->select('routines.*')
            ->selectRaw("{$haversineOrigin} AS origin_distance_km", [
                $sourceRoutine->origin_lat,
                $sourceRoutine->origin_lng,
                $sourceRoutine->origin_lat,
            ])
            ->selectRaw("{$haversineDest} AS destination_distance_km", [
                $sourceRoutine->destination_lat,
                $sourceRoutine->destination_lng,
                $sourceRoutine->destination_lat,
            ])
            ->where('routines.is_active', true)
            ->where('routines.user_id', '!=', $sourceRoutine->user_id)
            ->where('routines.role_in_routine', $oppositeRole->value)
            ->whereBetween('routines.origin_lat', [$originBox['min_lat'], $originBox['max_lat']])
            ->whereBetween('routines.origin_lng', [$originBox['min_lng'], $originBox['max_lng']])
            ->whereBetween('routines.destination_lat', [$destBox['min_lat'], $destBox['max_lat']])
            ->whereBetween('routines.destination_lng', [$destBox['min_lng'], $destBox['max_lng']])
            ->whereRaw('JSON_OVERLAPS(routines.days_of_week, CAST(? AS JSON))', [$daysJson])
            ->whereRaw(
                'ABS(TIME_TO_SEC(routines.departure_time) - TIME_TO_SEC(?)) <= ((routines.time_tolerance_minutes + ?) * 60)',
                [$sourceTime, $sourceTolerance]
            )
            ->havingRaw('origin_distance_km <= ? AND destination_distance_km <= ?', [$originRadius, $destRadius])
            ->get();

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
     * Evaluates compatibility between a driver routine and a passenger routine.
     * Serves as the single source of truth for both matching listings and ride request creation.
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

        $originDistanceKm = $this->costSplitService->haversineKm(
            $driverRoutine->origin_lat,
            $driverRoutine->origin_lng,
            $passengerRoutine->origin_lat,
            $passengerRoutine->origin_lng
        );

        $destinationDistanceKm = $this->costSplitService->haversineKm(
            $driverRoutine->destination_lat,
            $driverRoutine->destination_lng,
            $passengerRoutine->destination_lat,
            $passengerRoutine->destination_lng
        );

        if ($originDistanceKm > $maxOriginRadiusKm) {
            $reasons[] = sprintf('Origens muito distantes (%.1f km > %.1f km).', $originDistanceKm, $maxOriginRadiusKm);
        }

        if ($destinationDistanceKm > $maxDestinationRadiusKm) {
            $reasons[] = sprintf('Destinos muito distantes (%.1f km > %.1f km).', $destinationDistanceKm, $maxDestinationRadiusKm);
        }

        $timeDiffMinutes = abs($driverRoutine->departureMinutes() - $passengerRoutine->departureMinutes());
        $combinedTolerance = $driverRoutine->time_tolerance_minutes + $passengerRoutine->time_tolerance_minutes;

        if ($timeDiffMinutes > $combinedTolerance) {
            $reasons[] = sprintf(
                'Horários fora da tolerância combinada (%d min > %d min).',
                $timeDiffMinutes,
                $combinedTolerance
            );
        }

        $availableSeats = $driverRoutine->availableSeats($effectiveDays ?: $commonDays);
        if ($availableSeats < 1) {
            $reasons[] = 'Não há vagas disponíveis nos dias selecionados.';
        }

        // Compute normalized compatibility score (0..100)
        $originScore = max(0.0, 1.0 - ($originDistanceKm / max(0.5, $maxOriginRadiusKm)));
        $destScore = max(0.0, 1.0 - ($destinationDistanceKm / max(0.5, $maxDestinationRadiusKm)));
        $timeScore = $combinedTolerance > 0
            ? max(0.0, 1.0 - ($timeDiffMinutes / $combinedTolerance))
            : ($timeDiffMinutes === 0 ? 1.0 : 0.0);
        $maxDays = max(1, count($passengerRoutine->days_of_week ?? []));
        $daysScore = min(1.0, count($commonDays) / $maxDays);

        $score = (int) round(
            ($originScore * 35)
            + ($destScore * 35)
            + ($timeScore * 15)
            + ($daysScore * 15)
        );

        // Suggested public meeting point: midpoint between masked public origins (LGPD-safe)
        $meetingLat = round(($driverRoutine->origin_public_lat + $passengerRoutine->origin_public_lat) / 2, 6);
        $meetingLng = round(($driverRoutine->origin_public_lng + $passengerRoutine->origin_public_lng) / 2, 6);

        $costSplit = $this->costSplitService->estimateForPair(
            $driverRoutine,
            $passengerRoutine,
            $effectiveDays ?: ['mon']
        );

        $driverDetour = (float) ($driverRoutine->detour_radius_km ?? 0);
        $withinDriverDetour = $driverDetour <= 0
            ? true
            : ($originDistanceKm <= $driverDetour && $destinationDistanceKm <= $driverDetour);

        return [
            'compatible' => $reasons === [],
            'reasons' => $reasons,
            'driver_routine_id' => $driverRoutine->id,
            'passenger_routine_id' => $passengerRoutine->id,
            'common_days' => $commonDays,
            'origin_distance_km' => $originDistanceKm,
            'destination_distance_km' => $destinationDistanceKm,
            'driver_detour_radius_km' => $driverDetour,
            'within_driver_detour' => $withinDriverDetour,
            'time_diff_minutes' => $timeDiffMinutes,
            'combined_tolerance_minutes' => $combinedTolerance,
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
     * Computes geographic bounding box around (lat, lng) for fast indexed MySQL filtering.
     *
     * @return array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}
     */
    private function boundingBox(float $lat, float $lng, float $radiusKm): array
    {
        $latDelta = $radiusKm / 111.045;
        $lngDelta = $radiusKm / (111.045 * max(0.1, cos(deg2rad($lat))));

        return [
            'min_lat' => $lat - $latDelta,
            'max_lat' => $lat + $latDelta,
            'min_lng' => $lng - $lngDelta,
            'max_lng' => $lng + $lngDelta,
        ];
    }
}
