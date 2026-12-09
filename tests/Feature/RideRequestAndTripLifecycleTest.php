<?php

namespace Tests\Feature;

use App\Enums\MatchRequestStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Models\RideRequest;
use App\Models\RideTrip;
use App\Models\Routine;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RideRequestAndTripLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_ride_request_creation_is_idempotent_and_ignores_client_cost_or_status_tampering(): void
    {
        $driver = User::factory()->create(['role' => UserRole::USER]);
        $vehicle = Vehicle::factory()->for($driver)->create(['plate' => 'PPX-8B90']);
        $driverRoutine = Routine::factory()->driver(2)->for($driver)->create([
            'vehicle_id' => $vehicle->id,
            'origin_lat' => -20.3389,
            'origin_lng' => -40.2856,
            'destination_lat' => -20.3156,
            'destination_lng' => -40.2908,
            'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'departure_time' => '07:35:00',
            'time_tolerance_minutes' => 20,
            'detour_radius_km' => 4.0,
        ]);

        $passenger = User::factory()->create(['role' => UserRole::USER]);
        $passengerRoutine = Routine::factory()->passenger()->for($passenger)->create([
            'origin_lat' => -20.3474,
            'origin_lng' => -40.2892,
            'destination_lat' => -20.3148,
            'destination_lng' => -40.2899,
            'days_of_week' => ['mon', 'tue', 'wed'],
            'departure_time' => '07:40:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 0.0,
        ]);

        $payload = [
            'driver_routine_id' => $driverRoutine->id,
            'passenger_routine_id' => $passengerRoutine->id,
            'selected_days' => ['mon', 'wed'],
            'meeting_point_label' => 'Shopping Praia da Costa',
            'meeting_lat' => -20.3412,
            'meeting_lng' => -40.2870,
            // Malicious client tampering attempt:
            'estimated_cost_split' => 0.01,
            'status' => 'accepted',
        ];

        $idempotencyKey = 'test_req_idem_001';

        $first = $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post(AppRoutes::RIDE_REQUESTS_STORE, $payload);

        $rideRequest = RideRequest::query()->firstOrFail();
        $first->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $rideRequest));

        // Replaying with the exact same Idempotency-Key must NOT duplicate records
        $replay = $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post(AppRoutes::RIDE_REQUESTS_STORE, $payload);

        $replay->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $rideRequest));

        $this->assertDatabaseCount('ride_requests', 1);

        $rideRequest->refresh();
        $this->assertSame(MatchRequestStatus::PENDING, $rideRequest->status);
        $this->assertGreaterThanOrEqual(2.50, $rideRequest->estimated_cost_split);
        $this->assertNotEquals(0.01, $rideRequest->estimated_cost_split);

        // Reusing the same Idempotency-Key with a DIFFERENT payload must fail validation
        $conflict = $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post(AppRoutes::RIDE_REQUESTS_STORE, [
                ...$payload,
                'selected_days' => ['mon', 'tue', 'wed'],
            ]);

        $conflict->assertSessionHasErrors('idempotency_key');
    }

    public function test_driver_acceptance_generates_trips_and_prevents_seat_overbooking(): void
    {
        $driver = User::factory()->create(['role' => UserRole::USER, 'trips_count' => 0]);
        $driverRoutine = Routine::factory()->driver(seats: 1)->for($driver)->create([
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 3.0,
        ]);

        $passengerA = User::factory()->create(['role' => UserRole::USER, 'trips_count' => 0]);
        $routineA = Routine::factory()->passenger()->for($passengerA)->create([
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '07:20:00',
            'time_tolerance_minutes' => 15,
        ]);

        $passengerB = User::factory()->create(['role' => UserRole::USER]);
        $routineB = Routine::factory()->passenger()->for($passengerB)->create([
            'days_of_week' => ['mon', 'fri'],
            'departure_time' => '07:20:00',
            'time_tolerance_minutes' => 15,
        ]);

        // Both passengers submit requests while the single seat is still available
        $responseA = $this->actingAs($passengerA)
            ->withHeader('Idempotency-Key', 'req_a')
            ->post(route(AppRoutes::NAME_RIDE_REQUESTS_STORE), [
                'driver_routine_id' => $driverRoutine->id,
                'passenger_routine_id' => $routineA->id,
                'selected_days' => ['mon', 'wed'],
                'meeting_point_label' => 'Praça Jardim Camburi',
                'meeting_lat' => -20.2580,
                'meeting_lng' => -40.2670,
            ]);

        $responseB = $this->actingAs($passengerB)
            ->withHeader('Idempotency-Key', 'req_b')
            ->post(route(AppRoutes::NAME_RIDE_REQUESTS_STORE), [
                'driver_routine_id' => $driverRoutine->id,
                'passenger_routine_id' => $routineB->id,
                'selected_days' => ['mon', 'fri'],
                'meeting_point_label' => 'Av. Dante Michelini',
                'meeting_lat' => -20.2590,
                'meeting_lng' => -40.2650,
            ]);

        $requestA = RideRequest::query()->where('passenger_routine_id', $routineA->id)->firstOrFail();
        $requestB = RideRequest::query()->where('passenger_routine_id', $routineB->id)->firstOrFail();

        $responseA->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $requestA));
        $responseB->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $requestB));

        // Requester cannot self-accept (Policy protection)
        $this->actingAs($passengerA)
            ->post(route(AppRoutes::NAME_RIDE_REQUESTS_RESPOND, $requestA), ['decision' => 'accept'])
            ->assertForbidden();

        // Driver accepts passenger A (idempotent)
        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'accept_a')
            ->post(route(AppRoutes::NAME_RIDE_REQUESTS_RESPOND, $requestA), ['decision' => 'accept'])
            ->assertRedirect();

        $this->assertSame(MatchRequestStatus::ACCEPTED, $requestA->fresh()->status);
        $this->assertGreaterThan(0, RideTrip::query()->where('ride_request_id', $requestA->id)->count());

        // Driver tries to also accept passenger B overlapping Monday when seats = 1 -> blocked!
        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'accept_b')
            ->post(route(AppRoutes::NAME_RIDE_REQUESTS_RESPOND, $requestB), ['decision' => 'accept'])
            ->assertSessionHasErrors('seats');

        $this->assertSame(MatchRequestStatus::PENDING, $requestB->fresh()->status);

        // Full trip confirmation, completion, and review flow
        $trip = RideTrip::query()->where('ride_request_id', $requestA->id)->firstOrFail();
        $this->assertSame(TripStatus::SCHEDULED, $trip->status);

        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'confirm_d_1')
            ->post(route(AppRoutes::NAME_RIDE_TRIPS_CONFIRM, $trip))
            ->assertRedirect();

        $trip->refresh();
        $this->assertTrue($trip->driver_confirmed);
        $this->assertFalse($trip->passenger_confirmed);
        $this->assertSame(TripStatus::SCHEDULED, $trip->status);

        $this->actingAs($passengerA)
            ->withHeader('Idempotency-Key', 'confirm_p_1')
            ->post(route(AppRoutes::NAME_RIDE_TRIPS_CONFIRM, $trip))
            ->assertRedirect();

        $trip->refresh();
        $this->assertTrue($trip->driver_confirmed);
        $this->assertTrue($trip->passenger_confirmed);
        $this->assertSame(TripStatus::CONFIRMED, $trip->status);

        // Complete trip and verify atomic trips_count increment
        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'complete_1')
            ->post(route(AppRoutes::NAME_RIDE_TRIPS_COMPLETE, $trip))
            ->assertRedirect();

        $this->assertSame(TripStatus::COMPLETED, $trip->fresh()->status);
        $this->assertSame(1, $driver->fresh()->trips_count);
        $this->assertSame(1, $passengerA->fresh()->trips_count);

        // Passenger reviews driver -> server recalculates rating_avg
        $this->actingAs($passengerA)
            ->post(route(AppRoutes::NAME_REVIEWS_STORE), [
                'ride_trip_id' => $trip->id,
                'rating' => 5,
                'comment' => 'Motorista super pontual!',
            ])
            ->assertRedirect();

        $this->assertSame(5.0, $driver->fresh()->rating_avg);
    }
}
