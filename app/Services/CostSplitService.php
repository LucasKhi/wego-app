<?php

namespace App\Services;

use App\Models\PricingSetting;
use App\Models\Routine;

class CostSplitService
{
    private const EARTH_RADIUS_KM = 6371.0;

    private readonly RoadRoutingService $roadRoutingService;

    public function __construct(?RoadRoutingService $roadRoutingService = null)
    {
        $this->roadRoutingService = $roadRoutingService ?? new RoadRoutingService;
    }

    /**
     * Great-circle distance in kilometers using the Haversine formula.
     */
    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return round(self::EARTH_RADIUS_KM * $c, 2);
    }

    /**
     * Exact decimal pricing calculation for a single passenger's shared road segment.
     *
     * Rules:
     * - TB = bus_fare_brl / reference_distance_km (6 decimal places, HALF UP)
     * - CB_raw = round(shared_distance_km * TB, 2, HALF UP)
     * - CB = max(CB_raw, minimum_contribution_brl) [applied BEFORE service fee]
     * - TA = round(CB * (service_fee_percent / 100), 2, HALF UP) [additional fee, NOT deducted from driver]
     * - VP = CB + TA (exact sum in integer cents)
     *
     * @return array<string, mixed>
     */
    public function calculatePassengerCharge(
        float $sharedDistanceKm,
        ?PricingSetting $setting = null,
        ?float $driverRouteDistanceKm = null,
        string $distanceSource = 'osrm',
        int $daysPerWeek = 1
    ): array {
        $pricing = $setting ?? PricingSetting::current();
        $days = max(1, $daysPerWeek);

        $busFareBrl = round((float) $pricing->bus_fare_brl, 2);
        $referenceDistanceKm = round((float) $pricing->reference_distance_km, 3);
        $baseRateFormatted = PricingSetting::computeBaseRatePerKm($busFareBrl, $referenceDistanceKm);
        $baseRateFloat = (float) $baseRateFormatted;
        $serviceFeePercent = round(max(0.0, (float) $pricing->service_fee_percent), 2);
        $minimumContributionBrl = round(max(0.0, (float) $pricing->minimum_contribution_brl), 2);

        $normalizedSharedKm = round(max(0.0, $sharedDistanceKm), 3);
        $normalizedDriverKm = $driverRouteDistanceKm !== null
            ? round(max(0.0, $driverRouteDistanceKm), 3)
            : $normalizedSharedKm;

        // Exact integer micro-unit arithmetic (zero IEEE-754 rounding drift)
        // distanceMilles (10^-3 km) * rateMicros (10^-6 BRL/km) = rawNanos (10^-9 BRL)
        $distanceMilles = (int) round($normalizedSharedKm * 1_000, 0, PHP_ROUND_HALF_UP);
        $rateMicros = (int) round($baseRateFloat * 1_000_000, 0, PHP_ROUND_HALF_UP);
        $rawNanos = $distanceMilles * $rateMicros;

        // Convert 10^-9 BRL -> integer cents (10^-2 BRL) using exact HALF UP (+ 5_000_000 / 10_000_000)
        $cbRawCents = intdiv($rawNanos + 5_000_000, 10_000_000);
        $minCents = (int) round($minimumContributionBrl * 100, 0, PHP_ROUND_HALF_UP);

        $minimumApplied = $cbRawCents < $minCents;
        $cbCents = $minimumApplied ? $minCents : $cbRawCents;

        // Service fee in basis points (100.00% = 10_000 bps), exact HALF UP
        $feeBps = (int) round($serviceFeePercent * 100, 0, PHP_ROUND_HALF_UP);
        $taCents = intdiv(($cbCents * $feeBps) + 5_000, 10_000);

        // Total passenger charge = CB + TA (exact integer sum in cents)
        $vpCents = $cbCents + $taCents;
        $weeklyCents = $vpCents * $days;

        $baseContributionBrl = round($cbCents / 100, 2);
        $serviceFeeBrl = round($taCents / 100, 2);
        $totalPassengerBrl = round($vpCents / 100, 2);
        $weeklyEstimateBrl = round($weeklyCents / 100, 2);

        $kmFormatted = number_format($normalizedSharedKm, 1, ',', '.');
        $rateBr = number_format($baseRateFloat, 4, ',', '.');
        $cbBr = number_format($baseContributionBrl, 2, ',', '.');
        $taBr = number_format($serviceFeeBrl, 2, ',', '.');
        $feePctBr = number_format($serviceFeePercent, $serviceFeePercent == (int) $serviceFeePercent ? 0 : 2, ',', '.');

        $formulaSummary = $minimumApplied
            ? sprintf(
                '%s km compartilhados · contribuição mínima R$ %s (motorista) + taxa de serviço %s%% (R$ %s)',
                $kmFormatted,
                $cbBr,
                $feePctBr,
                $taBr
            )
            : sprintf(
                '%s km × R$ %s/km = R$ %s (motorista) + taxa de serviço %s%% (R$ %s)',
                $kmFormatted,
                $rateBr,
                $cbBr,
                $feePctBr,
                $taBr
            );

        return [
            'shared_distance_km' => $normalizedSharedKm,
            'driver_route_distance_km' => $normalizedDriverKm,
            'distance_source' => $distanceSource,
            'bus_fare_brl' => $busFareBrl,
            'reference_distance_km' => $referenceDistanceKm,
            'base_rate_per_km_brl' => $baseRateFloat,
            'base_rate_per_km_formatted' => $baseRateFormatted,
            'service_fee_percent' => $serviceFeePercent,
            'minimum_contribution_brl' => $minimumContributionBrl,
            'minimum_applied' => $minimumApplied,
            'base_contribution_brl' => $baseContributionBrl,
            'service_fee_brl' => $serviceFeeBrl,
            'total_passenger_brl' => $totalPassengerBrl,
            'driver_receives_brl' => $baseContributionBrl,
            'app_receives_brl' => $serviceFeeBrl,
            'weekly_estimate_brl' => $weeklyEstimateBrl,
            // Backward-compatible aliases preserved for existing consumers/UI
            'estimated_road_km' => $normalizedSharedKm,
            'total_trip_cost_brl' => $totalPassengerBrl,
            'per_person_per_trip_brl' => $totalPassengerBrl,
            'formula_summary' => $formulaSummary,
        ];
    }

    /**
     * Consolidates exact financial distribution across multiple already-rounded passenger charges.
     * Guarantees driver_total_brl + app_total_brl === total_collected_brl down to the cent.
     *
     * @param  list<array<string, mixed>>  $passengerCharges
     * @return array{
     *     passengers_count: int,
     *     driver_total_brl: float,
     *     app_total_brl: float,
     *     total_collected_brl: float
     * }
     */
    public function summarizeFinancialDistribution(array $passengerCharges): array
    {
        $driverTotalCents = 0;
        $appTotalCents = 0;
        $totalCollectedCents = 0;

        foreach ($passengerCharges as $charge) {
            $cbCents = (int) round(((float) ($charge['base_contribution_brl'] ?? 0.0)) * 100, 0, PHP_ROUND_HALF_UP);
            $taCents = (int) round(((float) ($charge['service_fee_brl'] ?? 0.0)) * 100, 0, PHP_ROUND_HALF_UP);
            $vpCents = isset($charge['total_passenger_brl'])
                ? (int) round(((float) $charge['total_passenger_brl']) * 100, 0, PHP_ROUND_HALF_UP)
                : ($cbCents + $taCents);

            $driverTotalCents += $cbCents;
            $appTotalCents += $taCents;
            $totalCollectedCents += $vpCents;
        }

        return [
            'passengers_count' => count($passengerCharges),
            'driver_total_brl' => round($driverTotalCents / 100, 2),
            'app_total_brl' => round($appTotalCents / 100, 2),
            'total_collected_brl' => round($totalCollectedCents / 100, 2),
        ];
    }

    /**
     * Server-side pricing estimation for a route segment (uses RoadRoutingService).
     *
     * @return array<string, mixed>
     */
    public function estimateForRoute(
        float $originLat,
        float $originLng,
        float $destinationLat,
        float $destinationLng,
        int $participantsCount = 2,
        int $daysPerWeek = 5,
        ?PricingSetting $setting = null
    ): array {
        $road = $this->roadRoutingService->roadDistanceKm(
            $originLat,
            $originLng,
            $destinationLat,
            $destinationLng
        );

        return $this->calculatePassengerCharge(
            sharedDistanceKm: $road['distance_km'],
            setting: $setting,
            driverRouteDistanceKm: $road['distance_km'],
            distanceSource: $road['source'],
            daysPerWeek: max(1, $daysPerWeek),
        );
    }

    /**
     * Server-side pricing estimation for a driver + passenger routine pair.
     * Always resolves the shared road segment via RoadRoutingService and validates against the driver's route.
     *
     * @param  list<string>  $sharedDays
     * @return array<string, mixed>
     */
    public function estimateForPair(
        Routine $driverRoutine,
        Routine $passengerRoutine,
        array $sharedDays,
        ?float $boardingLat = null,
        ?float $boardingLng = null,
        ?float $dropoffLat = null,
        ?float $dropoffLng = null,
        ?PricingSetting $setting = null
    ): array {
        $resolvedBoardingLat = $boardingLat ?? (float) $passengerRoutine->origin_lat;
        $resolvedBoardingLng = $boardingLng ?? (float) $passengerRoutine->origin_lng;
        $resolvedDropoffLat = $dropoffLat ?? (float) $passengerRoutine->destination_lat;
        $resolvedDropoffLng = $dropoffLng ?? (float) $passengerRoutine->destination_lng;

        $segment = $this->roadRoutingService->resolveSharedSegment(
            driverOriginLat: (float) $driverRoutine->origin_lat,
            driverOriginLng: (float) $driverRoutine->origin_lng,
            driverDestLat: (float) $driverRoutine->destination_lat,
            driverDestLng: (float) $driverRoutine->destination_lng,
            boardingLat: $resolvedBoardingLat,
            boardingLng: $resolvedBoardingLng,
            dropoffLat: $resolvedDropoffLat,
            dropoffLng: $resolvedDropoffLng,
        );

        return $this->calculatePassengerCharge(
            sharedDistanceKm: $segment['shared_distance_km'],
            setting: $setting,
            driverRouteDistanceKm: $segment['driver_route_distance_km'],
            distanceSource: $segment['source'],
            daysPerWeek: max(1, count($sharedDays)),
        );
    }
}
