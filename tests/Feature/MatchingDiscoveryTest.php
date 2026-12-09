<?php

namespace Tests\Feature;

use App\Enums\MatchRequestStatus;
use App\Enums\RoutineType;
use App\Enums\UserRole;
use App\Models\RideRequest;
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

class MatchingDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_matches_index_returns_compatible_routines_with_lgpd_masking_and_excludes_incompatible(): void
    {
        $passenger = User::factory()->create(['role' => UserRole::USER]);
        $passengerRoutine = Routine::factory()->passenger()->for($passenger)->create([
            'origin_label' => 'Av. Dante Michelini, 2100, Jardim Camburi, Vitória',
            'origin_lat' => -20.2602,
            'origin_lng' => -40.2641,
            'destination_label' => 'UFES — Campus Goiabeiras, Vitória',
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:20:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 0.0,
        ]);

        // Compatible driver (~0.6 km origin, same destination, overlapping days, 5 min diff)
        $compatibleDriver = User::factory()->create([
            'role' => UserRole::USER,
            'phone' => '(27) 99811-2201',
        ]);
        $vehicle = Vehicle::factory()->for($compatibleDriver)->create([
            'plate' => 'RQA-4E21',
        ]);
        $compatibleRoutine = Routine::factory()->driver(3)->for($compatibleDriver)->create([
            'vehicle_id' => $vehicle->id,
            'origin_label' => 'Rua Carlos Martins, 420, Jardim Camburi, Vitória',
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_label' => 'UFES — Campus Goiabeiras, Vitória',
            'destination_lat' => -20.2768,
            'destination_lng' => -40.3040,
            'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 3.0,
        ]);

        // Incompatible #1: no overlapping days
        Routine::factory()->driver(3)->create([
            'origin_lat' => -20.2570,
            'origin_lng' => -40.2680,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['sat', 'sun'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
        ]);

        // Incompatible #2: outside time tolerance (10:00 vs 07:20)
        Routine::factory()->driver(3)->create([
            'origin_lat' => -20.2570,
            'origin_lng' => -40.2680,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '10:00:00',
            'time_tolerance_minutes' => 15,
        ]);

        // Incompatible #3: far origin (> 15 km away, Guarapari)
        Routine::factory()->driver(3)->create([
            'origin_lat' => -20.6667,
            'origin_lng' => -40.4975,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
        ]);

        $this->assertSame(url(AppRoutes::MATCHES_INDEX), route(AppRoutes::NAME_MATCHES_INDEX));

        $response = $this->actingAs($passenger)->get(route(AppRoutes::NAME_MATCHES_INDEX, [
            'routine_id' => $passengerRoutine->id,
            'radius_km' => 5,
        ]));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Matches/Index')
            ->has('matches', 1)
            ->where('matches.0.candidate_routine.id', $compatibleRoutine->id)
            ->where('matches.0.candidate_routine.origin_is_masked', true)
            ->where('matches.0.candidate_routine.origin_lat', $compatibleRoutine->origin_public_lat)
            ->where('matches.0.candidate_routine.vehicle.plate', null)
            ->where('matches.0.candidate_routine.detour_radius_km', 3)
            ->where('matches.0.driver_detour_radius_km', 3)
            ->where('matches.0.within_driver_detour', true)
            ->where('matches.0.common_days', ['mon', 'wed', 'fri'])
            ->where('matches.0.available_seats', 3)
            ->has('matches.0.cost_split.per_person_per_trip_brl')
        );

        // Exact street number and exact phone must NOT leak prior to match acceptance
        $pageProps = $response->viewData('page')['props'];
        $candidate = $pageProps['matches'][0]['candidate_routine'];

        $this->assertStringNotContainsString('420', $candidate['origin_label']);
        $this->assertStringStartsWith('Região de ', $candidate['origin_label']);
        $this->assertStringNotContainsString('99811', (string) $candidate['user']['phone']);
        $this->assertNotEquals(RoutineType::PASSENGER->value, $candidate['role_in_routine']);
    }

    public function test_matches_preview_returns_lgpd_masked_driver_matches_and_validates_coordinates(): void
    {
        $viewer = User::factory()->create(['role' => UserRole::USER]);

        // Own driver routine must be excluded
        Routine::factory()->driver(3)->for($viewer)->create([
            'origin_lat' => -20.2600,
            'origin_lng' => -40.2640,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
        ]);

        // Compatible active driver routine with seats available
        $driver = User::factory()->create([
            'role' => UserRole::USER,
            'name' => 'Ana Motorista',
            'phone' => '(27) 99988-7766',
            'rating_avg' => 4.9,
            'is_verified' => true,
        ]);
        $vehicle = Vehicle::factory()->for($driver)->create([
            'model' => 'Hyundai HB20',
            'color' => 'Prata',
            'plate' => 'WEG-9Z99',
        ]);
        $compatible = Routine::factory()->driver(3)->for($driver)->create([
            'vehicle_id' => $vehicle->id,
            'title' => 'Jardim Camburi → UFES',
            'origin_label' => 'Rua Carlos Martins, 420, Jardim Camburi, Vitória',
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_label' => 'UFES — Campus Goiabeiras, Vitória',
            'destination_lat' => -20.2768,
            'destination_lng' => -40.3040,
            'days_of_week' => ['mon', 'tue', 'wed'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 3.0,
        ]);

        // Far driver routine (> 5 km) must be excluded
        Routine::factory()->driver(3)->create([
            'origin_lat' => -20.6667,
            'origin_lng' => -40.4975,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
        ]);

        // Inactive driver routine must be excluded
        Routine::factory()->driver(3)->create([
            'origin_lat' => -20.2570,
            'origin_lng' => -40.2680,
            'destination_lat' => -20.2768,
            'destination_lng' => -40.3040,
            'is_active' => false,
        ]);

        // Passenger routine must be excluded
        Routine::factory()->passenger()->create([
            'origin_lat' => -20.2570,
            'origin_lng' => -40.2680,
            'destination_lat' => -20.2768,
            'destination_lng' => -40.3040,
        ]);

        $this->assertSame(url(AppRoutes::MATCHES_PREVIEW), route(AppRoutes::NAME_MATCHES_PREVIEW));

        $response = $this->actingAs($viewer)->getJson(route(AppRoutes::NAME_MATCHES_PREVIEW, [
            'origin_lat' => -20.2602,
            'origin_lng' => -40.2641,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'radius_km' => 5,
        ]));

        $response->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonCount(1, 'matches')
            ->assertJsonPath('matches.0.id', $compatible->id)
            ->assertJsonPath('matches.0.title', 'Jardim Camburi → UFES')
            ->assertJsonPath('matches.0.departure_time', '07:15')
            ->assertJsonPath('matches.0.time_tolerance_minutes', 15)
            ->assertJsonPath('matches.0.days_of_week', ['mon', 'tue', 'wed'])
            ->assertJsonPath('matches.0.seats', 3)
            ->assertJsonPath('matches.0.available_seats', 3)
            ->assertJsonPath('matches.0.detour_radius_km', 3)
            ->assertJsonPath('matches.0.user.id', $driver->id)
            ->assertJsonPath('matches.0.user.name', 'Ana Motorista')
            ->assertJsonPath('matches.0.user.is_verified', true)
            ->assertJsonPath('matches.0.vehicle.model', 'Hyundai HB20')
            ->assertJsonPath('matches.0.vehicle.color', 'Prata')
            ->assertJsonMissingPath('matches.0.user.phone')
            ->assertJsonMissingPath('matches.0.vehicle.plate');

        $match = $response->json('matches.0');
        $this->assertStringStartsWith('Região de ', $match['origin_label']);
        $this->assertStringNotContainsString('420', $match['origin_label']);
        $this->assertLessThanOrEqual(5.0, $match['origin_distance_km']);
        $this->assertLessThanOrEqual(5.0, $match['destination_distance_km']);

        // Invalid coordinates must return 422
        $this->actingAs($viewer)
            ->getJson(route(AppRoutes::NAME_MATCHES_PREVIEW, [
                'origin_lat' => 120,
                'origin_lng' => -40.2641,
                'destination_lat' => -20.2764,
                'destination_lng' => -200,
                'radius_km' => 25,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['origin_lat', 'destination_lng', 'radius_km']);
    }

    public function test_full_corridor_matching_and_exclusive_passenger_time_tolerance(): void
    {
        Cache::flush();

        Http::fake(function (HttpClientRequest $request) {
            $url = $request->url();
            $isDriverRoute = str_contains($url, '-40.25,-20.19') || str_contains($url, '-40.2500,-20.1900');

            return Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => $isDriverRoute ? 22000 : 10000,
                        'duration' => $isDriverRoute ? 1800 : 900,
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
            ], 200);
        });

        // Long north-to-south driver route (~22 km), detour 3.0 km, fixed 06:20 departure (tolerance 0)
        $driver = User::factory()->create(['role' => UserRole::USER, 'name' => 'Marcos Corredor']);
        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create([
            'title' => 'Serra → Vila Velha',
            'origin_label' => 'Av. Central, Laranjeiras, Serra',
            'origin_lat' => -20.1900,
            'origin_lng' => -40.2500,
            'destination_label' => 'Praia da Costa, Vila Velha',
            'destination_lat' => -20.3800,
            'destination_lng' => -40.2500,
            'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'departure_time' => '06:20:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 3.0,
        ]);

        // Passenger #1: mid-route (>8 km from driver origin, ~1.5 km perpendicular from corridor), 06:00 + 20 min tolerance
        $passengerOk = User::factory()->create(['role' => UserRole::USER]);
        $routineOk = Routine::factory()->passenger()->for($passengerOk)->create([
            'origin_label' => 'Rua das Palmeiras, 100, Carapina',
            'origin_lat' => -20.2700,
            'origin_lng' => -40.2644,
            'destination_label' => 'Centro, Vitória',
            'destination_lat' => -20.3400,
            'destination_lng' => -40.2615,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '06:00:00',
            'time_tolerance_minutes' => 20,
            'detour_radius_km' => 0.0,
        ]);

        // Found via scheduled matches (GET /buscar-caronas)
        $this->actingAs($passengerOk)
            ->get(route(AppRoutes::NAME_MATCHES_INDEX, ['routine_id' => $routineOk->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Matches/Index')
                ->has('matches', 1)
                ->where('matches.0.candidate_routine.id', $driverRoutine->id)
                ->where('matches.0.within_driver_detour', true)
                ->where('matches.0.driver_detour_radius_km', 3)
            );

        // Found via immediate preview (GET /buscar-caronas/previa)
        $this->actingAs($passengerOk)
            ->getJson(route(AppRoutes::NAME_MATCHES_PREVIEW, [
                'origin_lat' => -20.2700,
                'origin_lng' => -40.2644,
                'destination_lat' => -20.3400,
                'destination_lng' => -40.2615,
                'departure_time' => '06:00',
                'time_tolerance_minutes' => 20,
                'days' => ['mon', 'wed'],
            ]))
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('matches.0.id', $driverRoutine->id)
            ->assertJsonPath('matches.0.detour_radius_km', 3);

        // Passenger #2: same mid-route points, but time tolerance is 15 min (06:00 vs 06:20 -> 20 > 15) -> NOT matched
        $passengerTightTime = User::factory()->create(['role' => UserRole::USER]);
        $routineTightTime = Routine::factory()->passenger()->for($passengerTightTime)->create([
            'origin_lat' => -20.2700,
            'origin_lng' => -40.2644,
            'destination_lat' => -20.3400,
            'destination_lng' => -40.2615,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '06:00:00',
            'time_tolerance_minutes' => 15,
            'detour_radius_km' => 0.0,
        ]);

        $this->actingAs($passengerTightTime)
            ->get(route(AppRoutes::NAME_MATCHES_INDEX, ['routine_id' => $routineTightTime->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Matches/Index')
                ->has('matches', 0)
            );

        $this->actingAs($passengerTightTime)
            ->getJson(route(AppRoutes::NAME_MATCHES_PREVIEW, [
                'origin_lat' => -20.2700,
                'origin_lng' => -40.2644,
                'destination_lat' => -20.3400,
                'destination_lng' => -40.2615,
                'departure_time' => '06:00',
                'time_tolerance_minutes' => 15,
            ]))
            ->assertOk()
            ->assertJsonPath('count', 0);

        // Passenger #3: ~4.5 km off corridor (exceeds driver's 3.0 km detour) -> NOT matched
        $passengerFar = User::factory()->create(['role' => UserRole::USER]);
        $routineFar = Routine::factory()->passenger()->for($passengerFar)->create([
            'origin_lat' => -20.2700,
            'origin_lng' => -40.2931,
            'destination_lat' => -20.3400,
            'destination_lng' => -40.2615,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '06:00:00',
            'time_tolerance_minutes' => 20,
            'detour_radius_km' => 0.0,
        ]);

        $this->actingAs($passengerFar)
            ->get(route(AppRoutes::NAME_MATCHES_INDEX, ['routine_id' => $routineFar->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Matches/Index')
                ->has('matches', 0)
            );

        $this->actingAs($passengerFar)
            ->getJson(route(AppRoutes::NAME_MATCHES_PREVIEW, [
                'origin_lat' => -20.2700,
                'origin_lng' => -40.2931,
                'destination_lat' => -20.3400,
                'destination_lng' => -40.2615,
                'departure_time' => '06:00',
                'time_tolerance_minutes' => 20,
            ]))
            ->assertOk()
            ->assertJsonPath('count', 0);
    }

    public function test_passenger_without_prior_routine_can_submit_immediate_ride_request_along_corridor(): void
    {
        Cache::flush();

        Http::fake(function (HttpClientRequest $request) {
            $url = $request->url();
            $isDriverRoute = str_contains($url, '-40.25,-20.19') || str_contains($url, '-40.2500,-20.1900');

            return Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => $isDriverRoute ? 22000 : 10000,
                        'duration' => $isDriverRoute ? 1800 : 900,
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
            ], 200);
        });

        $driver = User::factory()->create(['role' => UserRole::USER]);
        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create([
            'origin_lat' => -20.1900,
            'origin_lng' => -40.2500,
            'destination_lat' => -20.3800,
            'destination_lng' => -40.2500,
            'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'departure_time' => '06:20:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 3.0,
        ]);

        // Passenger starts with ZERO routines in database
        $passenger = User::factory()->create(['role' => UserRole::USER]);
        $this->assertSame(0, $passenger->routines()->count());
        $this->assertSame(url(AppRoutes::RIDE_REQUESTS_IMMEDIATE), route(AppRoutes::NAME_RIDE_REQUESTS_IMMEDIATE));

        $payload = [
            'driver_routine_id' => $driverRoutine->id,
            'origin_label' => 'Rua das Palmeiras, 150, Carapina',
            'origin_lat' => -20.2700,
            'origin_lng' => -40.2644,
            'destination_label' => 'Av. Central, 400, Centro',
            'destination_lat' => -20.3400,
            'destination_lng' => -40.2615,
            'selected_days' => ['mon', 'wed'],
            'departure_time' => '06:00',
            'time_tolerance_minutes' => 20,
        ];

        $immediateResponse = $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', 'immediate_corridor_01')
            ->post(AppRoutes::RIDE_REQUESTS_IMMEDIATE, $payload);

        // Passenger routine created with LGPD-masked origin coordinates and detour = 0
        $passengerRoutine = $passenger->routines()->firstOrFail();
        $this->assertSame(RoutineType::PASSENGER, $passengerRoutine->role_in_routine);
        $this->assertSame(0.0, $passengerRoutine->detour_radius_km);
        $this->assertSame(20, $passengerRoutine->time_tolerance_minutes);
        $this->assertNotEquals($passengerRoutine->origin_lat, $passengerRoutine->origin_public_lat);
        $this->assertNotEquals($passengerRoutine->origin_lng, $passengerRoutine->origin_public_lng);

        // RideRequest persisted with server-side pricing (10 km -> CB 7.29, TA 0.87, VP 8.16)
        $rideRequest = RideRequest::query()
            ->where('driver_routine_id', $driverRoutine->id)
            ->where('passenger_routine_id', $passengerRoutine->id)
            ->firstOrFail();

        $immediateResponse
            ->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $rideRequest))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(MatchRequestStatus::PENDING, $rideRequest->status);
        $this->assertSame(['mon', 'wed'], $rideRequest->selected_days);
        $this->assertSame(10.0, $rideRequest->shared_distance_km);
        $this->assertSame(7.29, $rideRequest->base_contribution_brl);
        $this->assertSame(0.87, $rideRequest->service_fee_brl);
        $this->assertSame(8.16, $rideRequest->total_passenger_brl);

        // Replaying with the same Idempotency-Key must not create duplicate requests
        $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', 'immediate_corridor_01')
            ->post(AppRoutes::RIDE_REQUESTS_IMMEDIATE, $payload)
            ->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $rideRequest));

        $this->assertDatabaseCount('ride_requests', 1);
    }
}
