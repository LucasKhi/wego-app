<?php

namespace Tests\Feature;

use App\Enums\RoutineType;
use App\Enums\UserRole;
use App\Models\Routine;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
