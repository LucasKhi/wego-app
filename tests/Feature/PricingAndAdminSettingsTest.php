<?php

namespace Tests\Feature;

use App\Enums\MatchRequestStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Models\PricingSetting;
use App\Models\RideRequest;
use App\Models\RideTrip;
use App\Models\Routine;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PricingAndAdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /**
     * Fakes OSRM responses: driver full route returns $driverMeters (default 22 km),
     * passenger shared segments return $passengerMeters (default 10 km).
     */
    private function fakeOsrmDistances(int $driverMeters = 22000, int $passengerMeters = 10000): void
    {
        Http::fake(function (HttpClientRequest $request) use ($driverMeters, $passengerMeters) {
            $url = $request->url();

            // Driver route starts at (-20.2569, -40.2683) -> lng,lat = -40.2683,-20.2569
            $isDriverRoute = str_contains($url, '-40.2683,-20.2569');
            $meters = $isDriverRoute ? $driverMeters : $passengerMeters;

            return Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => $meters,
                        'duration' => (int) round(($meters / 1000) * 120),
                    ],
                ],
            ], 200);
        });
    }

    public function test_admin_can_update_pricing_settings_and_standard_user_is_forbidden(): void
    {
        $admin = User::factory()->admin()->create();
        $standardUser = User::factory()->create(['role' => UserRole::USER]);

        $this->assertSame(url(AppRoutes::ADMIN_PRICING_UPDATE), route(AppRoutes::NAME_ADMIN_PRICING_UPDATE));
        $this->assertDatabaseCount('pricing_settings', 1);

        // Standard USER is blocked with 403
        $this->actingAs($standardUser)
            ->patch(AppRoutes::ADMIN_PRICING_UPDATE, [
                'bus_fare_brl' => 8.00,
                'reference_distance_km' => 8.0,
                'service_fee_percent' => 15.0,
                'minimum_contribution_brl' => 4.00,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('pricing_settings', 1);

        // ADMIN updates pricing settings and appends a new historical row with 6-decimal TB
        $this->actingAs($admin)
            ->from(AppRoutes::ADMIN_DASHBOARD)
            ->patch(AppRoutes::ADMIN_PRICING_UPDATE, [
                'bus_fare_brl' => 6.20,
                'reference_distance_km' => 7.0,
                'service_fee_percent' => 15.0,
                'minimum_contribution_brl' => 3.50,
            ])
            ->assertRedirect(AppRoutes::ADMIN_DASHBOARD)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('pricing_settings', 2);

        $latest = PricingSetting::current();
        $this->assertSame(6.20, $latest->bus_fare_brl);
        $this->assertSame(7.0, $latest->reference_distance_km);
        $this->assertSame(0.885714, $latest->base_rate_per_km_brl);
        $this->assertSame(15.0, $latest->service_fee_percent);
        $this->assertSame(3.50, $latest->minimum_contribution_brl);
        $this->assertSame($admin->id, $latest->updated_by_user_id);
        $this->assertSame('0.885714', $latest->toFrontendArray()['base_rate_per_km_formatted']);
    }

    public function test_existing_requests_and_trips_preserve_frozen_snapshot_after_admin_updates_pricing(): void
    {
        $this->fakeOsrmDistances(driverMeters: 22000, passengerMeters: 10000);

        $admin = User::factory()->admin()->create();
        $driver = User::factory()->create(['role' => UserRole::USER]);
        $vehicle = Vehicle::factory()->for($driver)->create();

        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create([
            'vehicle_id' => $vehicle->id,
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.3156,
            'destination_lng' => -40.2908,
            'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 4.0,
        ]);

        $passengerA = User::factory()->create(['role' => UserRole::USER]);
        $routineA = Routine::factory()->passenger()->for($passengerA)->create([
            'origin_lat' => -20.2602,
            'origin_lng' => -40.2641,
            'destination_lat' => -20.3148,
            'destination_lng' => -40.2899,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:20:00',
            'time_tolerance_minutes' => 15,
        ]);

        // Step 1: Create and accept request under initial pricing (5.10 / 7 / 12% / 2.50 -> TB 0.728571)
        $responseA = $this->actingAs($passengerA)
            ->withHeader('Idempotency-Key', 'snap_req_a')
            ->post(AppRoutes::RIDE_REQUESTS_STORE, [
                'driver_routine_id' => $driverRoutine->id,
                'passenger_routine_id' => $routineA->id,
                'selected_days' => ['mon', 'wed', 'fri'],
                'meeting_point_label' => 'Praça Jardim Camburi',
                'meeting_lat' => -20.2602,
                'meeting_lng' => -40.2641,
            ]);

        $requestA = RideRequest::query()->where('passenger_routine_id', $routineA->id)->firstOrFail();
        $responseA->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $requestA));

        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'snap_accept_a')
            ->post(route(AppRoutes::NAME_RIDE_REQUESTS_RESPOND, $requestA), ['decision' => 'accept'])
            ->assertRedirect();

        $tripA = RideTrip::query()->where('ride_request_id', $requestA->id)->firstOrFail();

        $this->assertSame(10.0, $requestA->shared_distance_km);
        $this->assertSame(22.0, $requestA->driver_route_distance_km);
        $this->assertSame(0.728571, $requestA->base_rate_per_km_brl);
        $this->assertSame(7.29, $requestA->base_contribution_brl);
        $this->assertSame(0.87, $requestA->service_fee_brl);
        $this->assertSame(8.16, $requestA->total_passenger_brl);

        $this->assertSame(7.29, $tripA->base_contribution_brl);
        $this->assertSame(0.87, $tripA->service_fee_brl);
        $this->assertSame(8.16, $tripA->total_passenger_brl);

        // Step 2: Admin changes platform pricing to 8.00 / 8.0 / 15% / 4.00 (TB = 1.000000)
        $this->actingAs($admin)
            ->patch(AppRoutes::ADMIN_PRICING_UPDATE, [
                'bus_fare_brl' => 8.00,
                'reference_distance_km' => 8.0,
                'service_fee_percent' => 15.0,
                'minimum_contribution_brl' => 4.00,
            ])
            ->assertSessionHasNoErrors();

        // Step 3: Existing RideRequest and RideTrip MUST keep original frozen values
        $requestA->refresh();
        $tripA->refresh();

        $this->assertSame(0.728571, $requestA->base_rate_per_km_brl);
        $this->assertSame(7.29, $requestA->base_contribution_brl);
        $this->assertSame(0.87, $requestA->service_fee_brl);
        $this->assertSame(8.16, $requestA->total_passenger_brl);
        $this->assertSame(7.29, $tripA->base_contribution_brl);
        $this->assertSame(0.87, $tripA->service_fee_brl);
        $this->assertSame(8.16, $tripA->total_passenger_brl);

        // Step 4: New request by Passenger B MUST use the updated pricing parameters
        $passengerB = User::factory()->create(['role' => UserRole::USER]);
        $routineB = Routine::factory()->passenger()->for($passengerB)->create([
            'origin_lat' => -20.2610,
            'origin_lng' => -40.2650,
            'destination_lat' => -20.3145,
            'destination_lng' => -40.2895,
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '07:20:00',
            'time_tolerance_minutes' => 15,
        ]);

        $responseB = $this->actingAs($passengerB)
            ->withHeader('Idempotency-Key', 'snap_req_b')
            ->post(AppRoutes::RIDE_REQUESTS_STORE, [
                'driver_routine_id' => $driverRoutine->id,
                'passenger_routine_id' => $routineB->id,
                'selected_days' => ['mon', 'wed'],
                'meeting_point_label' => 'Av. Dante Michelini',
                'meeting_lat' => -20.2610,
                'meeting_lng' => -40.2650,
            ]);

        $requestB = RideRequest::query()->where('passenger_routine_id', $routineB->id)->firstOrFail();
        $responseB->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $requestB));

        // 10 km * 1.000000 = 10.00 CB; 15% = 1.50 TA; 11.50 VP
        $this->assertSame(1.0, $requestB->base_rate_per_km_brl);
        $this->assertSame(15.0, $requestB->service_fee_percent);
        $this->assertSame(10.00, $requestB->base_contribution_brl);
        $this->assertSame(1.50, $requestB->service_fee_brl);
        $this->assertSame(11.50, $requestB->total_passenger_brl);
        $this->assertSame(11.50, $requestB->estimated_cost_split);
    }

    public function test_ride_request_store_ignores_tampered_pricing_fields_from_client(): void
    {
        $this->fakeOsrmDistances(driverMeters: 22000, passengerMeters: 10000);

        $driver = User::factory()->create(['role' => UserRole::USER]);
        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create([
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.3156,
            'destination_lng' => -40.2908,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 4.0,
        ]);

        $passenger = User::factory()->create(['role' => UserRole::USER]);
        $passengerRoutine = Routine::factory()->passenger()->for($passenger)->create([
            'origin_lat' => -20.2602,
            'origin_lng' => -40.2641,
            'destination_lat' => -20.3148,
            'destination_lng' => -40.2899,
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '07:20:00',
            'time_tolerance_minutes' => 15,
        ]);

        $tamperResponse = $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', 'tamper_req_01')
            ->post(AppRoutes::RIDE_REQUESTS_STORE, [
                'driver_routine_id' => $driverRoutine->id,
                'passenger_routine_id' => $passengerRoutine->id,
                'selected_days' => ['mon', 'wed'],
                'meeting_point_label' => 'Praça Central',
                'meeting_lat' => -20.2602,
                'meeting_lng' => -40.2641,
                // Attempted client-side pricing tampering:
                'estimated_cost_split' => 0.01,
                'base_contribution_brl' => 0.01,
                'service_fee_brl' => 0.00,
                'total_passenger_brl' => 0.01,
                'shared_distance_km' => 0.1,
                'base_rate_per_km_brl' => 0.001,
            ]);

        $rideRequest = RideRequest::query()->firstOrFail();
        $tamperResponse->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $rideRequest));

        $this->assertSame(MatchRequestStatus::PENDING, $rideRequest->status);
        $this->assertSame(10.0, $rideRequest->shared_distance_km);
        $this->assertSame(0.728571, $rideRequest->base_rate_per_km_brl);
        $this->assertSame(7.29, $rideRequest->base_contribution_brl);
        $this->assertSame(0.87, $rideRequest->service_fee_brl);
        $this->assertSame(8.16, $rideRequest->total_passenger_brl);
        $this->assertSame(8.16, $rideRequest->estimated_cost_split);
    }

    public function test_cancelling_ride_trip_records_full_refund(): void
    {
        $this->fakeOsrmDistances(driverMeters: 22000, passengerMeters: 10000);

        $driver = User::factory()->create(['role' => UserRole::USER]);
        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create([
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.3156,
            'destination_lng' => -40.2908,
            'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 4.0,
        ]);

        $passenger = User::factory()->create(['role' => UserRole::USER]);
        $passengerRoutine = Routine::factory()->passenger()->for($passenger)->create([
            'origin_lat' => -20.2602,
            'origin_lng' => -40.2641,
            'destination_lat' => -20.3148,
            'destination_lng' => -40.2899,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:20:00',
            'time_tolerance_minutes' => 15,
        ]);

        $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', 'refund_req_01')
            ->post(AppRoutes::RIDE_REQUESTS_STORE, [
                'driver_routine_id' => $driverRoutine->id,
                'passenger_routine_id' => $passengerRoutine->id,
                'selected_days' => ['mon', 'wed', 'fri'],
                'meeting_point_label' => 'Praça Jardim Camburi',
                'meeting_lat' => -20.2602,
                'meeting_lng' => -40.2641,
            ])
            ->assertRedirect();

        $rideRequest = RideRequest::query()->firstOrFail();

        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'refund_accept_01')
            ->post(route(AppRoutes::NAME_RIDE_REQUESTS_RESPOND, $rideRequest), ['decision' => 'accept'])
            ->assertRedirect();

        $trip = RideTrip::query()->where('ride_request_id', $rideRequest->id)->firstOrFail();

        $this->assertSame(0.0, $trip->refund_amount_brl);
        $this->assertSame('none', $trip->refund_status);

        $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', 'refund_cancel_01')
            ->post(route(AppRoutes::NAME_RIDE_TRIPS_CANCEL, $trip))
            ->assertRedirect();

        $trip->refresh();

        $this->assertSame(TripStatus::CANCELLED, $trip->status);
        $this->assertSame(8.16, $trip->total_passenger_brl);
        $this->assertSame($trip->total_passenger_brl, $trip->refund_amount_brl);
        $this->assertSame('full_refund', $trip->refund_status);
        $this->assertNotNull($trip->pricing_adjusted_at);
    }

    public function test_driver_rides_index_exposes_multi_passenger_financial_summary(): void
    {
        $this->fakeOsrmDistances(driverMeters: 22000, passengerMeters: 10000);

        $driver = User::factory()->create(['role' => UserRole::USER, 'name' => 'Carlos Motorista']);
        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create([
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.3156,
            'destination_lng' => -40.2908,
            'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 4.0,
        ]);

        $passengerA = User::factory()->create(['role' => UserRole::USER, 'name' => 'Ana Passageira']);
        $routineA = Routine::factory()->passenger()->for($passengerA)->create([
            'origin_lat' => -20.2602,
            'origin_lng' => -40.2641,
            'destination_lat' => -20.3148,
            'destination_lng' => -40.2899,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:20:00',
            'time_tolerance_minutes' => 15,
        ]);

        $passengerB = User::factory()->create(['role' => UserRole::USER, 'name' => 'Bruno Passageiro']);
        $routineB = Routine::factory()->passenger()->for($passengerB)->create([
            'origin_lat' => -20.2610,
            'origin_lng' => -40.2650,
            'destination_lat' => -20.3145,
            'destination_lng' => -40.2895,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:20:00',
            'time_tolerance_minutes' => 15,
        ]);

        foreach (
            [
                [$passengerA, $routineA, 'multi_req_a', 'multi_acc_a', -20.2602, -40.2641],
                [$passengerB, $routineB, 'multi_req_b', 'multi_acc_b', -20.2610, -40.2650],
            ] as [$passenger, $routine, $reqKey, $accKey, $lat, $lng]
        ) {
            $this->actingAs($passenger)
                ->withHeader('Idempotency-Key', $reqKey)
                ->post(AppRoutes::RIDE_REQUESTS_STORE, [
                    'driver_routine_id' => $driverRoutine->id,
                    'passenger_routine_id' => $routine->id,
                    'selected_days' => ['mon', 'wed', 'fri'],
                    'meeting_point_label' => 'Ponto Jardim Camburi',
                    'meeting_lat' => $lat,
                    'meeting_lng' => $lng,
                ])
                ->assertRedirect();

            $rideRequest = RideRequest::query()->where('passenger_routine_id', $routine->id)->firstOrFail();

            $this->actingAs($driver)
                ->withHeader('Idempotency-Key', $accKey)
                ->post(route(AppRoutes::NAME_RIDE_REQUESTS_RESPOND, $rideRequest), ['decision' => 'accept'])
                ->assertRedirect();
        }

        $response = $this->actingAs($driver)->get(AppRoutes::RIDES_INDEX);

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Rides/Index')
            ->has('trips.0.driver_trip_summary', fn (Assert $summary) => $summary
                ->where('driver_route_distance_km', 22)
                ->where('passengers_count', 2)
                ->has('passengers', 2)
                ->where('driver_total_brl', 14.58)
                ->where('app_total_brl', 1.74)
                ->where('total_collected_brl', 16.32)
            )
        );

        $trips = $response->viewData('page')['props']['trips'];
        $summary = $trips[0]['driver_trip_summary'];

        $passengerNames = array_column($summary['passengers'], 'name');
        sort($passengerNames);

        $this->assertSame(['Ana Passageira', 'Bruno Passageiro'], $passengerNames);
        foreach ($summary['passengers'] as $item) {
            $this->assertSame(10.0, (float) $item['shared_distance_km']);
            $this->assertSame(7.29, (float) $item['base_contribution_brl']);
            $this->assertSame(0.87, (float) $item['service_fee_brl']);
            $this->assertSame(8.16, (float) $item['total_passenger_brl']);
        }
    }
}
