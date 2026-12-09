<?php

namespace Tests\Feature;

use App\Enums\MatchRequestStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Models\Review;
use App\Models\RideRequest;
use App\Models\RideTrip;
use App\Models\Routine;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompleteRideAndProfileFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        Http::fake([
            '*/route/v1/driving/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => 10000,
                        'duration' => 900,
                        'geometry' => [
                            'type' => 'LineString',
                            'coordinates' => [
                                [-40.2683, -20.2569],
                                [-40.2850, -20.2665],
                                [-40.3042, -20.2764],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);
    }

    public function test_profile_complete_flow_overview_settings_preferences_routines_history_and_help(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::USER,
            'rating_avg' => 4.8,
            'trips_count' => 5,
            'notify_rides' => true,
            'quiet_weekends' => false,
            'hide_photo_until_confirmed' => false,
        ]);

        $driver = User::factory()->create(['role' => UserRole::USER, 'name' => 'Lucas Motorista']);
        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create();
        $passengerRoutine = Routine::factory()->passenger()->for($user)->create([
            'title' => 'Casa → UFES',
        ]);

        $rideRequest = RideRequest::query()->create([
            'driver_routine_id' => $driverRoutine->id,
            'passenger_routine_id' => $passengerRoutine->id,
            'requested_by_user_id' => $user->id,
            'selected_days' => ['mon', 'wed', 'fri'],
            'meeting_point_label' => 'Praça Jardim Camburi',
            'meeting_lat' => -20.2580,
            'meeting_lng' => -40.2670,
            'dropoff_label' => 'UFES — Campus Goiabeiras',
            'dropoff_lat' => -20.2764,
            'dropoff_lng' => -40.3042,
            'shared_distance_km' => 10.0,
            'driver_route_distance_km' => 10.0,
            'base_contribution_brl' => 7.29,
            'service_fee_brl' => 0.87,
            'total_passenger_brl' => 8.16,
            'estimated_cost_split' => 8.16,
            'status' => MatchRequestStatus::ACCEPTED,
        ]);

        // Completed and cancelled trips must appear in history; scheduled must NOT
        RideTrip::query()->create([
            'ride_request_id' => $rideRequest->id,
            'scheduled_date' => today()->subDays(2)->toDateString(),
            'departure_time' => '07:15:00',
            'driver_confirmed' => true,
            'passenger_confirmed' => true,
            'status' => TripStatus::COMPLETED,
            'base_contribution_brl' => 7.29,
            'service_fee_brl' => 0.87,
            'total_passenger_brl' => 8.16,
        ]);

        RideTrip::query()->create([
            'ride_request_id' => $rideRequest->id,
            'scheduled_date' => today()->subDay()->toDateString(),
            'departure_time' => '07:15:00',
            'driver_confirmed' => false,
            'passenger_confirmed' => false,
            'status' => TripStatus::CANCELLED,
            'base_contribution_brl' => 7.29,
            'service_fee_brl' => 0.87,
            'total_passenger_brl' => 8.16,
            'refund_amount_brl' => 8.16,
            'refund_status' => 'full_refund',
        ]);

        RideTrip::query()->create([
            'ride_request_id' => $rideRequest->id,
            'scheduled_date' => today()->addDay()->toDateString(),
            'departure_time' => '07:15:00',
            'driver_confirmed' => false,
            'passenger_confirmed' => false,
            'status' => TripStatus::SCHEDULED,
            'base_contribution_brl' => 7.29,
            'service_fee_brl' => 0.87,
            'total_passenger_brl' => 8.16,
        ]);

        // C: Profile overview
        $this->actingAs($user)
            ->get(AppRoutes::PROFILE_EDIT)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('stats.rating_avg', 4.8)
                ->where('stats.trips_count', 5)
                ->where('stats.routines_count', 1)
            );

        // C1: Settings & preferences persistence
        $this->actingAs($user)
            ->get(AppRoutes::PROFILE_SETTINGS)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Settings')
                ->where('preferences.notify_rides', true)
                ->where('preferences.quiet_weekends', false)
                ->where('preferences.hide_photo_until_confirmed', false)
            );

        $this->actingAs($user)
            ->from(AppRoutes::PROFILE_SETTINGS)
            ->patch(AppRoutes::PROFILE_PREFERENCES_UPDATE, [
                'notify_rides' => false,
                'quiet_weekends' => true,
                'hide_photo_until_confirmed' => true,
            ])
            ->assertRedirect(AppRoutes::PROFILE_SETTINGS)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertFalse($user->notify_rides);
        $this->assertTrue($user->quiet_weekends);
        $this->assertTrue($user->hide_photo_until_confirmed);

        // C2: User routines
        $this->actingAs($user)
            ->get(AppRoutes::PROFILE_ROUTINES)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Routines')
                ->has('routines', 1)
                ->where('routines.0.id', $passengerRoutine->id)
            );

        // C3: Ride history (only completed & cancelled)
        $this->actingAs($user)
            ->get(AppRoutes::PROFILE_HISTORY)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/History')
                ->has('trips', 2)
            );

        // C4: Help & community rules
        $this->actingAs($user)
            ->get(AppRoutes::PROFILE_HELP)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Help')
            );
    }

    public function test_ride_request_rejected_flow_renders_pending_then_rejected_status(): void
    {
        $driver = User::factory()->create(['role' => UserRole::USER, 'name' => 'Rafael Motorista']);
        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create([
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 3.0,
        ]);

        $passenger = User::factory()->create(['role' => UserRole::USER]);
        $passengerRoutine = Routine::factory()->passenger()->for($passenger)->create([
            'origin_lat' => -20.2580,
            'origin_lng' => -40.2670,
            'destination_lat' => -20.2760,
            'destination_lng' => -40.3040,
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
        ]);

        // F -> G: Passenger submits ride request
        $storeResponse = $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', 'reject_flow_req_1')
            ->post(AppRoutes::RIDE_REQUESTS_STORE, [
                'driver_routine_id' => $driverRoutine->id,
                'passenger_routine_id' => $passengerRoutine->id,
                'selected_days' => ['mon', 'wed'],
                'meeting_point_label' => 'Praça Jardim Camburi',
                'meeting_lat' => -20.2580,
                'meeting_lng' => -40.2670,
            ]);

        $rideRequest = RideRequest::query()->firstOrFail();
        $storeResponse->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $rideRequest));

        // G: RequestStatus shows pending
        $this->actingAs($passenger)
            ->get(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $rideRequest))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Rides/RequestStatus')
                ->where('rideRequest.id', $rideRequest->id)
                ->where('rideRequest.status', MatchRequestStatus::PENDING->value)
                ->where('rideRequest.can_cancel', true)
            );

        // H (Não) -> I: Driver rejects request
        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'reject_flow_resp_1')
            ->post(route(AppRoutes::NAME_RIDE_REQUESTS_RESPOND, $rideRequest), [
                'decision' => 'reject',
            ])
            ->assertRedirect();

        $this->actingAs($passenger)
            ->get(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $rideRequest))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Rides/RequestStatus')
                ->where('rideRequest.status', MatchRequestStatus::REJECTED->value)
            );
    }

    public function test_complete_trip_lifecycle_with_boarding_code_and_mutual_review_tags(): void
    {
        $driver = User::factory()->create(['role' => UserRole::USER, 'name' => 'Camila Motorista']);
        $vehicle = Vehicle::factory()->for($driver)->create([
            'model' => 'Hyundai HB20',
            'color' => 'Prata',
            'plate' => 'WEG-4B82',
        ]);
        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create([
            'vehicle_id' => $vehicle->id,
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 3.0,
        ]);

        $passengerA = User::factory()->create(['role' => UserRole::USER, 'name' => 'Ana Passageira']);
        $routineA = Routine::factory()->passenger()->for($passengerA)->create([
            'origin_lat' => -20.2580,
            'origin_lng' => -40.2670,
            'destination_lat' => -20.2760,
            'destination_lng' => -40.3040,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
        ]);

        $passengerB = User::factory()->create(['role' => UserRole::USER, 'name' => 'Bruno Passageiro']);
        $routineB = Routine::factory()->passenger()->for($passengerB)->create([
            'origin_lat' => -20.2585,
            'origin_lng' => -40.2675,
            'destination_lat' => -20.2762,
            'destination_lng' => -40.3041,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
        ]);

        // Both passengers request and driver accepts -> generates trips with 4-digit boarding_code
        foreach (
            [
                [$passengerA, $routineA, 'trip_flow_req_a', 'trip_flow_acc_a'],
                [$passengerB, $routineB, 'trip_flow_req_b', 'trip_flow_acc_b'],
            ] as [$passenger, $routine, $reqKey, $accKey]
        ) {
            $this->actingAs($passenger)
                ->withHeader('Idempotency-Key', $reqKey)
                ->post(AppRoutes::RIDE_REQUESTS_STORE, [
                    'driver_routine_id' => $driverRoutine->id,
                    'passenger_routine_id' => $routine->id,
                    'selected_days' => ['mon', 'wed', 'fri'],
                    'meeting_point_label' => 'Praça Jardim Camburi',
                    'meeting_lat' => -20.2580,
                    'meeting_lng' => -40.2670,
                ])
                ->assertRedirect();

            $rideRequest = RideRequest::query()->where('passenger_routine_id', $routine->id)->firstOrFail();

            $this->actingAs($driver)
                ->withHeader('Idempotency-Key', $accKey)
                ->post(route(AppRoutes::NAME_RIDE_REQUESTS_RESPOND, $rideRequest), ['decision' => 'accept'])
                ->assertRedirect();
        }

        $requestA = RideRequest::query()->where('passenger_routine_id', $routineA->id)->firstOrFail();
        $tripA = RideTrip::query()
            ->where('ride_request_id', $requestA->id)
            ->orderBy('scheduled_date')
            ->firstOrFail();

        $this->assertNotNull($tripA->boarding_code);
        $this->assertMatchesRegularExpression('/^\d{4}$/', (string) $tripA->boarding_code);

        // J: Passenger sees vehicle plate, all 3 participants on the date, and boarding_code
        $this->actingAs($passengerA)
            ->get(route(AppRoutes::NAME_RIDE_TRIPS_SHOW, $tripA))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Rides/TripFlow')
                ->where('trip.id', $tripA->id)
                ->where('trip.vehicle.plate', 'WEG-4B82')
                ->where('trip.boarding_code', $tripA->boarding_code)
                ->has('trip.participants', 3)
            );

        // J: Driver sees vehicle & participants, but boarding_code is hidden (null)
        $this->actingAs($driver)
            ->get(route(AppRoutes::NAME_RIDE_TRIPS_SHOW, $tripA))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Rides/TripFlow')
                ->where('trip.boarding_code', null)
                ->has('trip.participants', 3)
            );

        // K: Passenger cannot call /chegou (403)
        $this->actingAs($passengerA)
            ->post(route(AppRoutes::NAME_RIDE_TRIPS_ARRIVE, $tripA))
            ->assertForbidden();

        // K: Driver marks arrival -> status = arrived, arrived_at set
        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'trip_arrive_1')
            ->post(route(AppRoutes::NAME_RIDE_TRIPS_ARRIVE, $tripA))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $tripA->refresh();
        $this->assertSame(TripStatus::ARRIVED, $tripA->status);
        $this->assertNotNull($tripA->arrived_at);

        // L: Driver submits wrong boarding code -> validation error in PT-BR
        $wrongCode = $tripA->boarding_code === '0000' ? '1111' : '0000';

        $this->actingAs($driver)
            ->from(route(AppRoutes::NAME_RIDE_TRIPS_SHOW, $tripA))
            ->post(route(AppRoutes::NAME_RIDE_TRIPS_BOARD, $tripA), [
                'boarding_code' => $wrongCode,
            ])
            ->assertRedirect(route(AppRoutes::NAME_RIDE_TRIPS_SHOW, $tripA))
            ->assertSessionHasErrors('boarding_code');

        $this->assertStringContainsString(
            'Código de embarque incorreto',
            (string) session('errors')->first('boarding_code')
        );
        $this->assertSame(TripStatus::ARRIVED, $tripA->fresh()->status);

        // L -> M: Driver confirms boarding with the real 4-digit code -> status = in_progress, boarded_at set
        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'trip_board_1')
            ->post(route(AppRoutes::NAME_RIDE_TRIPS_BOARD, $tripA), [
                'boarding_code' => $tripA->boarding_code,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $tripA->refresh();
        $this->assertSame(TripStatus::IN_PROGRESS, $tripA->status);
        $this->assertNotNull($tripA->boarded_at);

        // M -> N: Driver completes the ride -> status = completed, completed_at set
        $this->actingAs($driver)
            ->withHeader('Idempotency-Key', 'trip_complete_1')
            ->post(route(AppRoutes::NAME_RIDE_TRIPS_COMPLETE, $tripA))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $tripA->refresh();
        $this->assertSame(TripStatus::COMPLETED, $tripA->status);
        $this->assertNotNull($tripA->completed_at);

        // N -> O: Passenger submits mutual review with tags and redirect_home = true
        $this->actingAs($passengerA)
            ->post(route(AppRoutes::NAME_REVIEWS_STORE), [
                'ride_trip_id' => $tripA->id,
                'rating' => 4,
                'tags' => ['Pontualidade', 'Direção segura'],
                'comment' => 'Viagem tranquila e pontual.',
                'redirect_home' => true,
            ])
            ->assertRedirect(route(AppRoutes::NAME_ROUTINES_INDEX))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $review = Review::query()
            ->where('ride_trip_id', $tripA->id)
            ->where('reviewer_id', $passengerA->id)
            ->firstOrFail();

        $this->assertSame(4, $review->rating);
        $this->assertSame(['Pontualidade', 'Direção segura'], $review->tags);
        $this->assertSame('Viagem tranquila e pontual.', $review->comment);
    }
}
