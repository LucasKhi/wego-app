<?php

namespace Tests\Unit;

use App\Enums\RoutineType;
use App\Models\Routine;
use App\Services\RoadRoutingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CorridorMatchingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /**
     * Fakes a straight north-to-south OSRM route (~22 km) from Serra (-20.1900, -40.2500)
     * to Vila Velha (-20.3800, -40.2500).
     */
    private function fakeNorthSouthCorridorOsrm(): void
    {
        Http::fake([
            '*/route/v1/driving/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => 22000,
                        'duration' => 1800,
                        'geometry' => [
                            'type' => 'LineString',
                            'coordinates' => [
                                [-40.2500, -20.1900],
                                [-40.2500, -20.2850],
                                [-40.2500, -20.3800],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);
    }

    private function buildNorthSouthDriverRoutine(): Routine
    {
        return new Routine([
            'role_in_routine' => RoutineType::DRIVER,
            'origin_lat' => -20.1900,
            'origin_lng' => -40.2500,
            'destination_lat' => -20.3800,
            'destination_lng' => -40.2500,
            'detour_radius_km' => 3.0,
            'time_tolerance_minutes' => 0,
        ]);
    }

    public function test_project_point_onto_polyline_computes_perpendicular_distance_and_progress(): void
    {
        $routing = new RoadRoutingService;
        $polyline = [
            ['lat' => -20.1900, 'lng' => -40.2500],
            ['lat' => -20.2850, 'lng' => -40.2500],
            ['lat' => -20.3800, 'lng' => -40.2500],
        ];

        // Mid-route point offset ~1.5 km west of the corridor (0.0144 deg lng at -20.27 lat)
        $projection = $routing->projectPointOntoPolyline(-20.2700, -40.2644, $polyline);

        $this->assertGreaterThan(1.3, $projection['distance_km']);
        $this->assertLessThan(1.7, $projection['distance_km']);
        $this->assertGreaterThan(8.0, $projection['progress_km']);
        $this->assertLessThan(9.5, $projection['progress_km']);
        $this->assertEqualsWithDelta(-20.2700, $projection['projected_lat'], 0.001);
        $this->assertEqualsWithDelta(-40.2500, $projection['projected_lng'], 0.001);
    }

    public function test_mid_route_passenger_within_detour_corridor_is_compatible(): void
    {
        $this->fakeNorthSouthCorridorOsrm();

        $routing = new RoadRoutingService;
        $driverRoutine = $this->buildNorthSouthDriverRoutine();

        // Pickup ~1.5 km off route mid-way; dropoff ~1.2 km off route further south
        $result = $routing->evaluateCorridor(
            driverRoutine: $driverRoutine,
            pickupLat: -20.2700,
            pickupLng: -40.2644,
            dropoffLat: -20.3400,
            dropoffLng: -40.2615,
            maxAllowedCorridorKm: 3.0,
        );

        $this->assertTrue($result['compatible']);
        $this->assertTrue($result['direction_valid']);
        $this->assertLessThanOrEqual(3.0, $result['pickup_detour_km']);
        $this->assertLessThanOrEqual(3.0, $result['dropoff_detour_km']);
        $this->assertGreaterThan($result['pickup_progress_km'], $result['dropoff_progress_km']);
        $this->assertSame(22.0, $result['driver_route_distance_km']);
    }

    public function test_passenger_outside_driver_detour_radius_is_rejected(): void
    {
        $this->fakeNorthSouthCorridorOsrm();

        $routing = new RoadRoutingService;
        $driverRoutine = $this->buildNorthSouthDriverRoutine();

        // Pickup ~4.5 km perpendicular off corridor (exceeds 3.0 km limit)
        $result = $routing->evaluateCorridor(
            driverRoutine: $driverRoutine,
            pickupLat: -20.2700,
            pickupLng: -40.2931,
            dropoffLat: -20.3400,
            dropoffLng: -40.2615,
            maxAllowedCorridorKm: 3.0,
        );

        $this->assertFalse($result['compatible']);
        $this->assertTrue($result['direction_valid']);
        $this->assertGreaterThan(3.0, $result['pickup_detour_km']);
    }

    public function test_passenger_in_opposite_direction_is_rejected(): void
    {
        $this->fakeNorthSouthCorridorOsrm();

        $routing = new RoadRoutingService;
        $driverRoutine = $this->buildNorthSouthDriverRoutine();

        // Driver goes north -> south; passenger boards in the south and exits in the north
        $result = $routing->evaluateCorridor(
            driverRoutine: $driverRoutine,
            pickupLat: -20.3400,
            pickupLng: -40.2615,
            dropoffLat: -20.2700,
            dropoffLng: -40.2644,
            maxAllowedCorridorKm: 3.0,
        );

        $this->assertFalse($result['compatible']);
        $this->assertFalse($result['direction_valid']);
        $this->assertLessThanOrEqual(3.0, $result['pickup_detour_km']);
        $this->assertLessThanOrEqual(3.0, $result['dropoff_detour_km']);
    }
}
