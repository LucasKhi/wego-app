<?php

namespace Tests\Feature;

use App\Enums\MatchRequestStatus;
use App\Enums\RoutineType;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Models\RideRequest;
use App\Models\RideTrip;
use App\Models\Routine;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_admin_dashboard_and_view_global_metrics_and_history(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Administrador WeGo',
            'email' => 'admin@wego.test',
        ]);

        $driver = User::factory()->create([
            'name' => 'Lucas Andrade',
            'role' => UserRole::USER,
        ]);

        $passenger = User::factory()->create([
            'name' => 'Mariana Souza',
            'role' => UserRole::USER,
        ]);

        $driverRoutine = Routine::factory()->driver(3)->for($driver)->create([
            'title' => 'Jardim Camburi → UFES',
            'detour_radius_km' => 3.5,
            'is_active' => true,
        ]);

        $passengerRoutine = Routine::factory()->passenger()->for($passenger)->create([
            'title' => 'Jardim Camburi → UFES (Passageiro)',
            'detour_radius_km' => 0.0,
            'is_active' => false,
        ]);

        $rideRequest = RideRequest::query()->create([
            'driver_routine_id' => $driverRoutine->id,
            'passenger_routine_id' => $passengerRoutine->id,
            'requested_by_user_id' => $passenger->id,
            'selected_days' => ['mon', 'wed'],
            'meeting_point_label' => 'Av. Dante Michelini, Vitória',
            'meeting_lat' => -20.2602,
            'meeting_lng' => -40.2641,
            'estimated_cost_split' => 6.50,
            'status' => MatchRequestStatus::ACCEPTED,
            'responded_at' => now(),
        ]);

        RideTrip::query()->create([
            'ride_request_id' => $rideRequest->id,
            'scheduled_date' => now()->addDay()->format('Y-m-d'),
            'departure_time' => '07:15:00',
            'driver_confirmed' => true,
            'passenger_confirmed' => false,
            'status' => TripStatus::SCHEDULED,
        ]);

        $this->assertSame(url(AppRoutes::ADMIN_DASHBOARD), route(AppRoutes::NAME_ADMIN_DASHBOARD));

        $this->actingAs($admin)
            ->get(AppRoutes::ADMIN_DASHBOARD)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('metrics.total_users', 3)
                ->where('metrics.admin_users', 1)
                ->where('metrics.standard_users', 2)
                ->where('metrics.total_routines', 2)
                ->where('metrics.active_routines', 1)
                ->where('metrics.driver_routines', 1)
                ->where('metrics.passenger_routines', 1)
                ->where('metrics.total_requests', 1)
                ->where('metrics.accepted_requests', 1)
                ->where('metrics.total_trips', 1)
                ->where('metrics.scheduled_trips', 1)
                ->has('users', 3)
                ->has('routines', 2)
                ->has('recentTrips', 1)
                ->has('recentRequests', 1)
                ->where('recentTrips.0.driver.name', 'Lucas Andrade')
                ->where('recentTrips.0.passenger.name', 'Mariana Souza')
            );
    }

    public function test_standard_user_receives_forbidden_on_admin_routes(): void
    {
        $standardUser = User::factory()->create(['role' => UserRole::USER]);
        $targetUser = User::factory()->create(['role' => UserRole::USER]);
        $routine = Routine::factory()->driver()->for($targetUser)->create(['is_active' => true]);

        $this->actingAs($standardUser)
            ->get(AppRoutes::ADMIN_DASHBOARD)
            ->assertForbidden();

        $this->actingAs($standardUser)
            ->getJson(AppRoutes::ADMIN_DASHBOARD)
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->actingAs($standardUser)
            ->patch(route(AppRoutes::NAME_ADMIN_USERS_ROLE, $targetUser), [
                'role' => UserRole::ADMIN->value,
            ])
            ->assertForbidden();

        $this->actingAs($standardUser)
            ->patch(route(AppRoutes::NAME_ADMIN_ROUTINES_TOGGLE, $routine))
            ->assertForbidden();

        $this->assertSame(UserRole::USER, $targetUser->fresh()->role);
        $this->assertTrue($routine->fresh()->is_active);
    }

    public function test_admin_can_promote_and_demote_other_users_but_cannot_demote_sole_active_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['role' => UserRole::USER]);

        // Único administrador não pode se rebaixar
        $this->actingAs($admin)
            ->from(AppRoutes::ADMIN_DASHBOARD)
            ->patch(route(AppRoutes::NAME_ADMIN_USERS_ROLE, $admin), [
                'role' => UserRole::USER->value,
            ])
            ->assertRedirect(AppRoutes::ADMIN_DASHBOARD)
            ->assertSessionHas('error', 'Não é possível remover o único administrador ativo da plataforma.');

        $this->assertSame(UserRole::ADMIN, $admin->fresh()->role);

        // Promove usuário comum para ADMIN
        $this->actingAs($admin)
            ->from(AppRoutes::ADMIN_DASHBOARD)
            ->patch(route(AppRoutes::NAME_ADMIN_USERS_ROLE, $member), [
                'role' => UserRole::ADMIN->value,
            ])
            ->assertRedirect(AppRoutes::ADMIN_DASHBOARD)
            ->assertSessionHas('success');

        $this->assertSame(UserRole::ADMIN, $member->fresh()->role);

        // Rebaixa o segundo ADMIN de volta para USER
        $this->actingAs($admin)
            ->from(AppRoutes::ADMIN_DASHBOARD)
            ->patch(route(AppRoutes::NAME_ADMIN_USERS_ROLE, $member), [
                'role' => UserRole::USER->value,
            ])
            ->assertRedirect(AppRoutes::ADMIN_DASHBOARD)
            ->assertSessionHas('success');

        $this->assertSame(UserRole::USER, $member->fresh()->role);
    }

    public function test_admin_can_toggle_any_routine_active_status(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create(['role' => UserRole::USER]);
        $routine = Routine::factory()->driver()->for($owner)->create(['is_active' => true]);

        $this->actingAs($admin)
            ->from(AppRoutes::ADMIN_DASHBOARD)
            ->patch(route(AppRoutes::NAME_ADMIN_ROUTINES_TOGGLE, $routine))
            ->assertRedirect(AppRoutes::ADMIN_DASHBOARD)
            ->assertSessionHas('success');

        $this->assertFalse($routine->fresh()->is_active);

        $this->actingAs($admin)
            ->from(AppRoutes::ADMIN_DASHBOARD)
            ->patch(route(AppRoutes::NAME_ADMIN_ROUTINES_TOGGLE, $routine))
            ->assertRedirect(AppRoutes::ADMIN_DASHBOARD)
            ->assertSessionHas('success');

        $this->assertTrue($routine->fresh()->is_active);
    }

    public function test_same_standard_user_can_create_driver_and_passenger_routines_without_separate_accounts(): void
    {
        $user = User::factory()->create(['role' => UserRole::USER]);
        Vehicle::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(AppRoutes::ROUTINES_STORE, [
                'title' => 'Ida de Carro — Jardim Camburi → UFES',
                'role_in_routine' => RoutineType::DRIVER->value,
                'origin_label' => 'Rua Carlos Martins, 420, Jardim Camburi, Vitória',
                'origin_lat' => -20.2569,
                'origin_lng' => -40.2683,
                'destination_label' => 'UFES — Campus Goiabeiras, Vitória',
                'destination_lat' => -20.2764,
                'destination_lng' => -40.3042,
                'days_of_week' => ['mon', 'wed', 'fri'],
                'departure_time' => '07:15',
                'time_tolerance_minutes' => 15,
                'detour_radius_km' => 3.5,
                'seats' => 3,
            ])
            ->assertRedirect(route(AppRoutes::NAME_ROUTINES_INDEX));

        $this->actingAs($user)
            ->post(AppRoutes::ROUTINES_STORE, [
                'title' => 'Volta de Carona — UFES → Jardim Camburi',
                'role_in_routine' => RoutineType::PASSENGER->value,
                'origin_label' => 'UFES — Campus Goiabeiras, Vitória',
                'origin_lat' => -20.2764,
                'origin_lng' => -40.3042,
                'destination_label' => 'Av. Dante Michelini, Jardim Camburi, Vitória',
                'destination_lat' => -20.2602,
                'destination_lng' => -40.2641,
                'days_of_week' => ['tue', 'thu'],
                'departure_time' => '18:10',
                'time_tolerance_minutes' => 20,
                'seats' => 1,
            ])
            ->assertRedirect(route(AppRoutes::NAME_ROUTINES_INDEX));

        $routines = Routine::query()->where('user_id', $user->id)->get();

        $this->assertCount(2, $routines);
        $this->assertTrue($routines->contains(fn (Routine $r): bool => $r->role_in_routine === RoutineType::DRIVER && $r->detour_radius_km === 3.5));
        $this->assertTrue($routines->contains(fn (Routine $r): bool => $r->role_in_routine === RoutineType::PASSENGER && $r->detour_radius_km === 0.0));
    }

    public function test_admin_dashboard_supports_user_and_routine_query_filters(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Ana Admin',
            'email' => 'ana.admin@wego.test',
        ]);
        $user = User::factory()->create([
            'name' => 'Bruno Passageiro',
            'email' => 'bruno@wego.test',
            'role' => UserRole::USER,
        ]);

        Routine::factory()->driver()->for($user)->create(['is_active' => true]);
        Routine::factory()->passenger()->for($user)->create(['is_active' => false]);

        $this->actingAs($admin)
            ->get(route(AppRoutes::NAME_ADMIN_DASHBOARD, [
                'search' => 'bruno',
                'role' => 'USER',
                'routine_status' => 'INACTIVE',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('filters.search', 'bruno')
                ->where('filters.role', 'USER')
                ->where('filters.routine_status', 'INACTIVE')
                ->has('users', 1)
                ->where('users.0.email', 'bruno@wego.test')
                ->has('routines', 1)
                ->where('routines.0.is_active', false)
            );
    }

    public function test_user_role_cast_resiliently_reads_legacy_and_lowercase_roles_without_value_error(): void
    {
        $legacyAdmin = User::factory()->create();
        $legacyDriver = User::factory()->create();
        $legacyClient = User::factory()->create();

        DB::table('users')->where('id', $legacyAdmin->id)->update(['role' => 'admin']);
        DB::table('users')->where('id', $legacyDriver->id)->update(['role' => 'driver']);
        DB::table('users')->where('id', $legacyClient->id)->update(['role' => 'client']);

        $reloadedAdmin = User::query()->findOrFail($legacyAdmin->id);
        $reloadedDriver = User::query()->findOrFail($legacyDriver->id);
        $reloadedClient = User::query()->findOrFail($legacyClient->id);

        $this->assertSame(UserRole::ADMIN, $reloadedAdmin->role);
        $this->assertTrue($reloadedAdmin->isAdmin());
        $this->assertSame(UserRole::USER, $reloadedDriver->role);
        $this->assertSame(UserRole::USER, $reloadedClient->role);

        $this->actingAs($reloadedAdmin)
            ->get(AppRoutes::WELCOME)
            ->assertOk();

        $this->actingAs($reloadedAdmin)
            ->get(AppRoutes::ADMIN_DASHBOARD)
            ->assertOk();
    }
}
