<?php

namespace Tests\Unit;

use App\Models\PricingSetting;
use App\Services\CostSplitService;
use App\Services\RoadRoutingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class PricingCalculationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function defaultSetting(): PricingSetting
    {
        return new PricingSetting([
            'bus_fare_brl' => 5.10,
            'reference_distance_km' => 7.000,
            'base_rate_per_km_brl' => 0.728571,
            'service_fee_percent' => 12.00,
            'minimum_contribution_brl' => 2.50,
        ]);
    }

    public function test_base_rate_per_km_uses_six_decimal_precision_half_up(): void
    {
        $this->assertSame('0.728571', PricingSetting::computeBaseRatePerKm(5.10, 7.0));
        $this->assertSame('1.000000', PricingSetting::computeBaseRatePerKm(8.00, 8.0));
        $this->assertSame('0.885714', PricingSetting::computeBaseRatePerKm(6.20, 7.0));

        $this->expectException(InvalidArgumentException::class);
        PricingSetting::computeBaseRatePerKm(5.10, 0.0);
    }

    public function test_ten_km_passenger_charge_matches_exact_formula_without_minimum(): void
    {
        $service = new CostSplitService;
        $charge = $service->calculatePassengerCharge(
            sharedDistanceKm: 10.0,
            setting: $this->defaultSetting(),
            driverRouteDistanceKm: 22.0,
            distanceSource: 'osrm',
        );

        $this->assertSame('0.728571', $charge['base_rate_per_km_formatted']);
        $this->assertSame(0.728571, $charge['base_rate_per_km_brl']);
        $this->assertSame(10.0, $charge['shared_distance_km']);
        $this->assertSame(22.0, $charge['driver_route_distance_km']);
        $this->assertFalse($charge['minimum_applied']);
        $this->assertSame(7.29, $charge['base_contribution_brl']);
        $this->assertSame(0.87, $charge['service_fee_brl']);
        $this->assertSame(8.16, $charge['total_passenger_brl']);
        $this->assertSame(7.29, $charge['driver_receives_brl']);
        $this->assertSame(0.87, $charge['app_receives_brl']);
        $this->assertSame(8.16, $charge['per_person_per_trip_brl']);
    }

    public function test_two_km_passenger_charge_applies_minimum_before_service_fee(): void
    {
        $service = new CostSplitService;
        $charge = $service->calculatePassengerCharge(
            sharedDistanceKm: 2.0,
            setting: $this->defaultSetting(),
            driverRouteDistanceKm: 12.0,
            distanceSource: 'osrm',
        );

        $this->assertTrue($charge['minimum_applied']);
        $this->assertSame(2.50, $charge['base_contribution_brl']);
        $this->assertSame(0.30, $charge['service_fee_brl']);
        $this->assertSame(2.80, $charge['total_passenger_brl']);
        $this->assertSame(2.50, $charge['driver_receives_brl']);
        $this->assertSame(0.30, $charge['app_receives_brl']);
    }

    public function test_multi_passenger_distribution_for_three_passengers_of_ten_km(): void
    {
        $service = new CostSplitService;
        $setting = $this->defaultSetting();

        $chargeA = $service->calculatePassengerCharge(10.0, $setting, 22.0);
        $chargeB = $service->calculatePassengerCharge(10.0, $setting, 22.0);
        $chargeC = $service->calculatePassengerCharge(10.0, $setting, 22.0);

        $summary = $service->summarizeFinancialDistribution([$chargeA, $chargeB, $chargeC]);

        $this->assertSame(3, $summary['passengers_count']);
        $this->assertSame(21.87, $summary['driver_total_brl']);
        $this->assertSame(2.61, $summary['app_total_brl']);
        $this->assertSame(24.48, $summary['total_collected_brl']);
        $this->assertSame(
            $summary['total_collected_brl'],
            round($summary['driver_total_brl'] + $summary['app_total_brl'], 2)
        );
    }

    public function test_road_routing_service_parses_osrm_distance_and_caches_result(): void
    {
        Http::fake([
            '*/route/v1/driving/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => 10000,
                        'duration' => 900,
                    ],
                ],
            ], 200),
        ]);

        $routing = new RoadRoutingService;

        $first = $routing->roadDistanceKm(-20.2569, -40.2683, -20.3156, -40.2908);
        $second = $routing->roadDistanceKm(-20.2569, -40.2683, -20.3156, -40.2908);

        $this->assertSame(10.0, $first['distance_km']);
        $this->assertSame(15, $first['duration_minutes']);
        $this->assertSame('osrm', $first['source']);
        $this->assertSame($first, $second);

        Http::assertSentCount(1);
    }

    public function test_road_routing_service_uses_calibrated_road_fallback_when_osrm_fails(): void
    {
        Http::fake([
            '*' => Http::response(['message' => 'Service Unavailable'], 503),
        ]);

        $routing = new RoadRoutingService;

        $fromLat = -20.2569;
        $fromLng = -40.2683;
        $toLat = -20.3156;
        $toLng = -40.2908;

        $result = $routing->roadDistanceKm($fromLat, $fromLng, $toLat, $toLng);
        $haversine = $routing->haversineKm($fromLat, $fromLng, $toLat, $toLng);
        $fallbackFactor = (float) config('wego.routing.fallback_road_factor', 1.25);

        $this->assertSame('road_estimated_fallback', $result['source']);
        $this->assertGreaterThan($haversine, $result['distance_km']);
        $this->assertSame(round(max(0.5, $haversine * $fallbackFactor), 3), $result['distance_km']);
        $this->assertGreaterThanOrEqual(2, $result['duration_minutes']);
    }

    public function test_resolve_shared_segment_never_exceeds_driver_route_distance(): void
    {
        Http::fake([
            '*/route/v1/driving/*' => Http::sequence()
                ->push([
                    'code' => 'Ok',
                    'routes' => [['distance' => 8500, 'duration' => 780]],
                ], 200)
                ->push([
                    'code' => 'Ok',
                    'routes' => [['distance' => 11200, 'duration' => 1020]],
                ], 200),
        ]);

        $routing = new RoadRoutingService;

        $segment = $routing->resolveSharedSegment(
            driverOriginLat: -20.2569,
            driverOriginLng: -40.2683,
            driverDestLat: -20.3156,
            driverDestLng: -40.2908,
            boardingLat: -20.2500,
            boardingLng: -40.2600,
            dropoffLat: -20.3200,
            dropoffLng: -40.2950,
        );

        $this->assertSame(8.5, $segment['driver_route_distance_km']);
        $this->assertSame(8.5, $segment['shared_distance_km']);
        $this->assertLessThanOrEqual($segment['driver_route_distance_km'], $segment['shared_distance_km']);
        $this->assertSame('osrm', $segment['source']);
    }
}
