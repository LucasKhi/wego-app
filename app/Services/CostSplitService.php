<?php

namespace App\Services;

use App\Models\Routine;

class CostSplitService
{
    private const EARTH_RADIUS_KM = 6371.0;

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
     * Server-side transparent solidarity cost split estimation.
     * Never relies on any client-submitted monetary value.
     *
     * @param  int  $participantsCount  Total people sharing the car (driver + passengers, min 2)
     * @param  int  $daysPerWeek  Number of shared days per week
     * @return array{
     *     straight_distance_km: float,
     *     estimated_road_km: float,
     *     fuel_cost_brl: float,
     *     maintenance_cost_brl: float,
     *     total_trip_cost_brl: float,
     *     participants_count: int,
     *     per_person_per_trip_brl: float,
     *     weekly_estimate_brl: float,
     *     formula_summary: string
     * }
     */
    public function estimateForRoute(
        float $originLat,
        float $originLng,
        float $destinationLat,
        float $destinationLng,
        int $participantsCount = 2,
        int $daysPerWeek = 5
    ): array {
        $participants = max(2, $participantsCount);
        $days = max(1, $daysPerWeek);

        $straightKm = $this->haversineKm($originLat, $originLng, $destinationLat, $destinationLng);
        $windingFactor = (float) config('wego.cost_split.road_winding_factor', 1.25);
        $fuelPrice = (float) config('wego.cost_split.fuel_price_brl_per_liter', 6.19);
        $kmPerLiter = (float) config('wego.cost_split.avg_consumption_km_per_liter', 10.5);
        $maintenancePerKm = (float) config('wego.cost_split.maintenance_brl_per_km', 0.18);
        $minPerPerson = (float) config('wego.cost_split.minimum_per_person_brl', 2.50);

        $roadKm = round(max(1.0, $straightKm * $windingFactor), 2);
        $fuelCost = round(($roadKm / $kmPerLiter) * $fuelPrice, 2);
        $maintenanceCost = round($roadKm * $maintenancePerKm, 2);
        $totalTripCost = round($fuelCost + $maintenanceCost, 2);

        $perPerson = round(max($minPerPerson, $totalTripCost / $participants), 2);
        $weeklyEstimate = round($perPerson * $days, 2);

        return [
            'straight_distance_km' => $straightKm,
            'estimated_road_km' => $roadKm,
            'fuel_cost_brl' => $fuelCost,
            'maintenance_cost_brl' => $maintenanceCost,
            'total_trip_cost_brl' => $totalTripCost,
            'participants_count' => $participants,
            'per_person_per_trip_brl' => $perPerson,
            'weekly_estimate_brl' => $weeklyEstimate,
            'formula_summary' => sprintf(
                '%.1f km estimados ÷ %d pessoas (combustível R$ %.2f/L + manutenção R$ %.2f/km)',
                $roadKm,
                $participants,
                $fuelPrice,
                $maintenancePerKm
            ),
        ];
    }

    /**
     * Convenience helper computing split for a driver + passenger routine pair.
     *
     * @param  list<string>  $sharedDays
     * @return array<string, mixed>
     */
    public function estimateForPair(Routine $driverRoutine, Routine $passengerRoutine, array $sharedDays): array
    {
        // Use the shared segment (passenger meeting/origin region to destination)
        // so the passenger only shares the cost of the stretch ridden together.
        $existingAcceptedCount = max(0, $driverRoutine->seats - $driverRoutine->availableSeats($sharedDays));
        $participants = max(2, 1 + $existingAcceptedCount + 1);

        return $this->estimateForRoute(
            originLat: $passengerRoutine->origin_public_lat,
            originLng: $passengerRoutine->origin_public_lng,
            destinationLat: $driverRoutine->destination_lat,
            destinationLng: $driverRoutine->destination_lng,
            participantsCount: $participants,
            daysPerWeek: max(1, count($sharedDays)),
        );
    }
}
