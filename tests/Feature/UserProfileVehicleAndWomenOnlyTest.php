<?php

namespace Tests\Feature;

use App\Enums\RoutineType;
use App\Enums\UserGender;
use App\Enums\UserRole;
use App\Models\RideRequest;
use App\Models\Routine;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserProfileVehicleAndWomenOnlyTest extends TestCase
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

    public function test_user_can_save_demographics_and_vehicle_validate_errors_and_remove_vehicle(): void
    {
        $otherUser = User::factory()->create(['role' => UserRole::USER]);
        Vehicle::factory()->for($otherUser)->create(['plate' => 'DUP-9Z99']);

        $user = User::factory()->create([
            'role' => UserRole::USER,
            'birth_date' => null,
            'gender' => null,
        ]);

        // 1. Save full demographics + vehicle (lowercase plate normalized to uppercase)
        $this->actingAs($user)
            ->from(AppRoutes::PROFILE_SETTINGS)
            ->patch(AppRoutes::PROFILE_UPDATE, [
                'name' => 'Mariana Costa',
                'email' => $user->email,
                'birth_date' => '1997-04-12',
                'gender' => UserGender::FEMALE->value,
                'vehicle_model' => 'Hyundai HB20',
                'vehicle_plate' => 'abc-1d23',
                'vehicle_color' => 'Prata',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Mariana Costa', $user->name);
        $this->assertSame('1997-04-12', $user->birth_date?->format('Y-m-d'));
        $this->assertSame(UserGender::FEMALE, $user->gender);
        $this->assertTrue($user->hasRegisteredVehicle());

        $vehicle = $user->vehicles()->firstOrFail();
        $this->assertSame('Hyundai HB20', $vehicle->model);
        $this->assertSame('ABC-1D23', $vehicle->plate);
        $this->assertSame('Prata', $vehicle->color);

        // 2. Partial vehicle fields are rejected in PT-BR
        $this->actingAs($user)
            ->from(AppRoutes::PROFILE_SETTINGS)
            ->patch(AppRoutes::PROFILE_UPDATE, [
                'name' => 'Mariana Costa',
                'email' => $user->email,
                'vehicle_model' => 'Chevrolet Onix',
                'vehicle_plate' => '',
                'vehicle_color' => '',
            ])
            ->assertRedirect(AppRoutes::PROFILE_SETTINGS)
            ->assertSessionHasErrors(['vehicle_plate', 'vehicle_color']);

        // 3. Duplicate plate belonging to another account is rejected
        $this->actingAs($user)
            ->from(AppRoutes::PROFILE_SETTINGS)
            ->patch(AppRoutes::PROFILE_UPDATE, [
                'name' => 'Mariana Costa',
                'email' => $user->email,
                'vehicle_model' => 'Chevrolet Onix',
                'vehicle_plate' => 'dup-9z99',
                'vehicle_color' => 'Branco',
            ])
            ->assertRedirect(AppRoutes::PROFILE_SETTINGS)
            ->assertSessionHasErrors(['vehicle_plate']);

        // 4. Updating only name/email does NOT erase the saved vehicle
        $this->actingAs($user)
            ->patch(AppRoutes::PROFILE_UPDATE, [
                'name' => 'Mariana C. Silva',
                'email' => $user->email,
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->hasRegisteredVehicle());
        $this->assertSame('ABC-1D23', $user->vehicles()->firstOrFail()->plate);

        // 5. Explicit remove_vehicle = true with empty fields removes the vehicle
        $this->actingAs($user)
            ->patch(AppRoutes::PROFILE_UPDATE, [
                'name' => 'Mariana C. Silva',
                'email' => $user->email,
                'vehicle_model' => '',
                'vehicle_plate' => '',
                'vehicle_color' => '',
                'remove_vehicle' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->hasRegisteredVehicle());
        $this->assertSame(0, $user->vehicles()->count());
    }

    public function test_driver_routine_requires_registered_vehicle_while_passenger_routine_does_not(): void
    {
        $user = User::factory()->create(['role' => UserRole::USER]);
        $this->assertFalse($user->hasRegisteredVehicle());

        // Driver routine without vehicle -> blocked with PT-BR error on vehicle_id
        $this->actingAs($user)
            ->from(AppRoutes::ROUTINES_INDEX)
            ->post(AppRoutes::ROUTINES_STORE, [
                'title' => 'Jardim Camburi → UFES',
                'role_in_routine' => RoutineType::DRIVER->value,
                'origin_label' => 'Jardim Camburi, Vitória',
                'origin_lat' => -20.2569,
                'origin_lng' => -40.2683,
                'destination_label' => 'UFES, Vitória',
                'destination_lat' => -20.2764,
                'destination_lng' => -40.3042,
                'days_of_week' => ['mon', 'wed'],
                'departure_time' => '07:15',
                'detour_radius_km' => 3.0,
                'seats' => 3,
            ])
            ->assertRedirect(AppRoutes::ROUTINES_INDEX)
            ->assertSessionHasErrors('vehicle_id');

        $this->assertDatabaseCount('routines', 0);

        // Passenger routine without vehicle -> allowed normally
        $this->actingAs($user)
            ->post(AppRoutes::ROUTINES_STORE, [
                'title' => 'Passageiro sem carro',
                'role_in_routine' => RoutineType::PASSENGER->value,
                'origin_label' => 'Jardim Camburi, Vitória',
                'origin_lat' => -20.2580,
                'origin_lng' => -40.2670,
                'destination_label' => 'UFES, Vitória',
                'destination_lat' => -20.2760,
                'destination_lng' => -40.3040,
                'days_of_week' => ['mon', 'wed'],
                'departure_time' => '07:15',
                'time_tolerance_minutes' => 15,
                'seats' => 1,
            ])
            ->assertRedirect(route(AppRoutes::NAME_ROUTINES_INDEX))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $user->routines()->count());

        // After registering a vehicle, driver routine succeeds and links vehicle_id automatically
        $vehicle = Vehicle::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(AppRoutes::ROUTINES_STORE, [
                'title' => 'Motorista com carro',
                'role_in_routine' => RoutineType::DRIVER->value,
                'origin_label' => 'Jardim Camburi, Vitória',
                'origin_lat' => -20.2569,
                'origin_lng' => -40.2683,
                'destination_label' => 'UFES, Vitória',
                'destination_lat' => -20.2764,
                'destination_lng' => -40.3042,
                'days_of_week' => ['mon', 'wed'],
                'departure_time' => '07:15',
                'detour_radius_km' => 3.0,
                'seats' => 3,
            ])
            ->assertRedirect(route(AppRoutes::NAME_ROUTINES_INDEX))
            ->assertSessionHasNoErrors();

        $driverRoutine = Routine::query()
            ->where('user_id', $user->id)
            ->where('role_in_routine', RoutineType::DRIVER->value)
            ->firstOrFail();

        $this->assertSame($vehicle->id, $driverRoutine->vehicle_id);
    }

    public function test_women_only_filter_works_for_non_male_users_and_returns_only_female_drivers(): void
    {
        // Create 4 compatible drivers with different genders
        $femaleDriver = User::factory()->female()->create(['name' => 'Beatriz Motorista']);
        $femaleVehicle = Vehicle::factory()->for($femaleDriver)->create();
        $femaleRoutine = Routine::factory()->driver(3)->for($femaleDriver)->create([
            'vehicle_id' => $femaleVehicle->id,
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'wed', 'fri'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 3.0,
        ]);

        foreach ([UserGender::MALE, UserGender::NON_BINARY, null] as $otherGender) {
            $otherDriver = User::factory()->create(['gender' => $otherGender]);
            $otherVehicle = Vehicle::factory()->for($otherDriver)->create();
            Routine::factory()->driver(3)->for($otherDriver)->create([
                'vehicle_id' => $otherVehicle->id,
                'origin_lat' => -20.2569,
                'origin_lng' => -40.2683,
                'destination_lat' => -20.2764,
                'destination_lng' => -40.3042,
                'days_of_week' => ['mon', 'wed', 'fri'],
                'departure_time' => '07:15:00',
                'time_tolerance_minutes' => 0,
                'detour_radius_km' => 3.0,
            ]);
        }

        foreach ([UserGender::FEMALE, UserGender::NON_BINARY, UserGender::PREFER_NOT_TO_SAY] as $viewerGender) {
            $viewer = User::factory()->create([
                'role' => UserRole::USER,
                'gender' => $viewerGender,
            ]);

            $this->actingAs($viewer)
                ->post(AppRoutes::ROUTINES_STORE, [
                    'title' => "Rotina {$viewerGender->value}",
                    'role_in_routine' => RoutineType::PASSENGER->value,
                    'origin_label' => 'Jardim Camburi, Vitória',
                    'origin_lat' => -20.2580,
                    'origin_lng' => -40.2670,
                    'destination_label' => 'UFES, Vitória',
                    'destination_lat' => -20.2760,
                    'destination_lng' => -40.3040,
                    'days_of_week' => ['mon', 'wed'],
                    'departure_time' => '07:15',
                    'time_tolerance_minutes' => 15,
                    'seats' => 1,
                    'women_only' => true,
                ])
                ->assertRedirect(route(AppRoutes::NAME_ROUTINES_INDEX))
                ->assertSessionHasNoErrors();

            $passengerRoutine = $viewer->routines()->firstOrFail();
            $this->assertTrue($passengerRoutine->women_only);

            // Scheduled matches return ONLY the female driver
            $this->actingAs($viewer)
                ->get(route(AppRoutes::NAME_MATCHES_INDEX, ['routine_id' => $passengerRoutine->id]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Matches/Index')
                    ->has('matches', 1)
                    ->where('matches.0.candidate_routine.id', $femaleRoutine->id)
                );

            // Immediate preview with women_only=1 returns ONLY the female driver
            $this->actingAs($viewer)
                ->getJson(route(AppRoutes::NAME_MATCHES_PREVIEW, [
                    'origin_lat' => -20.2580,
                    'origin_lng' => -40.2670,
                    'destination_lat' => -20.2760,
                    'destination_lng' => -40.3040,
                    'women_only' => 1,
                ]))
                ->assertOk()
                ->assertJsonPath('count', 1)
                ->assertJsonPath('matches.0.id', $femaleRoutine->id);
        }
    }

    public function test_immediate_ride_request_with_women_only_blocks_male_driver_and_allows_female_driver(): void
    {
        $maleDriver = User::factory()->male()->create();
        $maleVehicle = Vehicle::factory()->for($maleDriver)->create();
        $maleRoutine = Routine::factory()->driver(3)->for($maleDriver)->create([
            'vehicle_id' => $maleVehicle->id,
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 3.0,
        ]);

        $femaleDriver = User::factory()->female()->create();
        $femaleVehicle = Vehicle::factory()->for($femaleDriver)->create();
        $femaleRoutine = Routine::factory()->driver(3)->for($femaleDriver)->create([
            'vehicle_id' => $femaleVehicle->id,
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 3.0,
        ]);

        $passenger = User::factory()->female()->create();

        // Targeting male driver with women_only = true -> blocked server-side by evaluatePair
        $this->actingAs($passenger)
            ->from(AppRoutes::ROUTINES_INDEX)
            ->withHeader('Idempotency-Key', 'wo_male_blocked')
            ->post(AppRoutes::RIDE_REQUESTS_IMMEDIATE, [
                'driver_routine_id' => $maleRoutine->id,
                'origin_label' => 'Jardim Camburi, Vitória',
                'origin_lat' => -20.2580,
                'origin_lng' => -40.2670,
                'destination_label' => 'UFES, Vitória',
                'destination_lat' => -20.2760,
                'destination_lng' => -40.3040,
                'selected_days' => ['mon', 'wed'],
                'departure_time' => '07:15',
                'time_tolerance_minutes' => 20,
                'women_only' => true,
            ])
            ->assertRedirect(AppRoutes::ROUTINES_INDEX)
            ->assertSessionHasErrors('compatibility');

        $this->assertDatabaseCount('ride_requests', 0);

        // Targeting female driver with women_only = true -> succeeds
        $response = $this->actingAs($passenger)
            ->withHeader('Idempotency-Key', 'wo_female_ok')
            ->post(AppRoutes::RIDE_REQUESTS_IMMEDIATE, [
                'driver_routine_id' => $femaleRoutine->id,
                'origin_label' => 'Jardim Camburi, Vitória',
                'origin_lat' => -20.2580,
                'origin_lng' => -40.2670,
                'destination_label' => 'UFES, Vitória',
                'destination_lat' => -20.2760,
                'destination_lng' => -40.3040,
                'selected_days' => ['mon', 'wed'],
                'departure_time' => '07:15',
                'time_tolerance_minutes' => 20,
                'women_only' => true,
            ]);

        $rideRequest = RideRequest::query()->firstOrFail();
        $response->assertRedirect(route(AppRoutes::NAME_RIDE_REQUESTS_SHOW, $rideRequest));
        $this->assertSame($femaleRoutine->id, $rideRequest->driver_routine_id);
        $this->assertTrue($rideRequest->passengerRoutine->women_only);
    }

    public function test_male_user_cannot_enable_women_only_filter(): void
    {
        $femaleDriver = User::factory()->female()->create();
        $femaleVehicle = Vehicle::factory()->for($femaleDriver)->create();
        $femaleRoutine = Routine::factory()->driver(3)->for($femaleDriver)->create([
            'vehicle_id' => $femaleVehicle->id,
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 3.0,
        ]);

        $otherMaleDriver = User::factory()->male()->create();
        $otherMaleVehicle = Vehicle::factory()->for($otherMaleDriver)->create();
        Routine::factory()->driver(3)->for($otherMaleDriver)->create([
            'vehicle_id' => $otherMaleVehicle->id,
            'origin_lat' => -20.2569,
            'origin_lng' => -40.2683,
            'destination_lat' => -20.2764,
            'destination_lng' => -40.3042,
            'days_of_week' => ['mon', 'wed'],
            'departure_time' => '07:15:00',
            'time_tolerance_minutes' => 0,
            'detour_radius_km' => 3.0,
        ]);

        $maleUser = User::factory()->male()->create(['role' => UserRole::USER]);

        // 1. POST /minhas-rotinas with women_only = true -> blocked
        $this->actingAs($maleUser)
            ->from(AppRoutes::ROUTINES_INDEX)
            ->post(AppRoutes::ROUTINES_STORE, [
                'title' => 'Tentativa filtro',
                'role_in_routine' => RoutineType::PASSENGER->value,
                'origin_label' => 'Jardim Camburi, Vitória',
                'origin_lat' => -20.2580,
                'origin_lng' => -40.2670,
                'destination_label' => 'UFES, Vitória',
                'destination_lat' => -20.2760,
                'destination_lng' => -40.3040,
                'days_of_week' => ['mon', 'wed'],
                'departure_time' => '07:15',
                'time_tolerance_minutes' => 15,
                'seats' => 1,
                'women_only' => true,
            ])
            ->assertRedirect(AppRoutes::ROUTINES_INDEX)
            ->assertSessionHasErrors('women_only');

        // 2. POST /solicitacoes-carona/imediata with women_only = true -> blocked
        $this->actingAs($maleUser)
            ->from(AppRoutes::ROUTINES_INDEX)
            ->post(AppRoutes::RIDE_REQUESTS_IMMEDIATE, [
                'driver_routine_id' => $femaleRoutine->id,
                'origin_label' => 'Jardim Camburi, Vitória',
                'origin_lat' => -20.2580,
                'origin_lng' => -40.2670,
                'destination_label' => 'UFES, Vitória',
                'destination_lat' => -20.2760,
                'destination_lng' => -40.3040,
                'selected_days' => ['mon', 'wed'],
                'departure_time' => '07:15',
                'time_tolerance_minutes' => 20,
                'women_only' => true,
            ])
            ->assertRedirect(AppRoutes::ROUTINES_INDEX)
            ->assertSessionHasErrors('women_only');

        // 3. GET /buscar-caronas/previa?women_only=1 ignores the filter for male users (returns both drivers)
        $this->actingAs($maleUser)
            ->getJson(route(AppRoutes::NAME_MATCHES_PREVIEW, [
                'origin_lat' => -20.2580,
                'origin_lng' => -40.2670,
                'destination_lat' => -20.2760,
                'destination_lng' => -40.3040,
                'women_only' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('count', 2);
    }
}
