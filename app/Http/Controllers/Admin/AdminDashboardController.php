<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DayOfWeek;
use App\Enums\MatchRequestStatus;
use App\Enums\RoutineType;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePricingSettingRequest;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\IncidentReport;
use App\Models\PricingSetting;
use App\Models\Review;
use App\Models\RideRequest;
use App\Models\RideTrip;
use App\Models\Routine;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = strtoupper(trim((string) $request->query('role', 'ALL')));
        if (! in_array($roleFilter, ['ALL', UserRole::ADMIN->value, UserRole::USER->value], true)) {
            $roleFilter = 'ALL';
        }

        $routineStatus = strtoupper(trim((string) $request->query('routine_status', 'ALL')));
        if (! in_array($routineStatus, ['ALL', 'ACTIVE', 'INACTIVE'], true)) {
            $routineStatus = 'ALL';
        }

        $metrics = [
            'total_users' => User::query()->count(),
            'verified_users' => User::query()
                ->where(function ($query): void {
                    $query->whereNotNull('email_verified_at')
                        ->orWhere('is_verified', true);
                })
                ->count(),
            'admin_users' => User::query()->where('role', UserRole::ADMIN->value)->count(),
            'standard_users' => User::query()->where('role', UserRole::USER->value)->count(),

            'total_routines' => Routine::query()->count(),
            'active_routines' => Routine::query()->where('is_active', true)->count(),
            'driver_routines' => Routine::query()->where('role_in_routine', RoutineType::DRIVER->value)->count(),
            'passenger_routines' => Routine::query()->where('role_in_routine', RoutineType::PASSENGER->value)->count(),

            'total_requests' => RideRequest::query()->count(),
            'pending_requests' => RideRequest::query()->where('status', MatchRequestStatus::PENDING->value)->count(),
            'accepted_requests' => RideRequest::query()->where('status', MatchRequestStatus::ACCEPTED->value)->count(),

            'total_trips' => RideTrip::query()->count(),
            'scheduled_trips' => RideTrip::query()->where('status', TripStatus::SCHEDULED->value)->count(),
            'confirmed_trips' => RideTrip::query()->where('status', TripStatus::CONFIRMED->value)->count(),
            'completed_trips' => RideTrip::query()->where('status', TripStatus::COMPLETED->value)->count(),
            'canceled_trips' => RideTrip::query()->where('status', TripStatus::CANCELLED->value)->count(),

            'total_incidents' => IncidentReport::query()->count(),
            'total_reviews' => Review::query()->count(),
        ];

        $usersQuery = User::query()
            ->withCount('routines')
            ->latest('id');

        if ($search !== '') {
            $like = '%'.mb_strtolower($search).'%';
            $usersQuery->where(function ($query) use ($like): void {
                $query->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
            });
        }

        if ($roleFilter !== 'ALL') {
            $usersQuery->where('role', $roleFilter);
        }

        $users = $usersQuery
            ->limit(50)
            ->get()
            ->map(static function (User $user): array {
                $role = $user->role ?? UserRole::USER;

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role->value,
                    'role_label' => $role->label(),
                    'is_verified' => (bool) ($user->is_verified || $user->email_verified_at !== null),
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'organization_name' => $user->organization_name,
                    'routines_count' => (int) $user->routines_count,
                    'trips_count' => (int) $user->trips_count,
                    'rating_avg' => (float) $user->rating_avg,
                    'created_at' => $user->created_at?->toIso8601String(),
                ];
            })
            ->values();

        $routinesQuery = Routine::query()
            ->with('user:id,name,email')
            ->latest('id');

        if ($routineStatus === 'ACTIVE') {
            $routinesQuery->where('is_active', true);
        } elseif ($routineStatus === 'INACTIVE') {
            $routinesQuery->where('is_active', false);
        }

        $routines = $routinesQuery
            ->limit(50)
            ->get()
            ->map(static function (Routine $routine): array {
                return [
                    'id' => $routine->id,
                    'title' => $routine->title,
                    'role_in_routine' => $routine->role_in_routine->value,
                    'role_label' => $routine->role_in_routine->shortLabel(),
                    'origin_label' => $routine->origin_label,
                    'destination_label' => $routine->destination_label,
                    'departure_time' => substr((string) $routine->departure_time, 0, 5),
                    'seats' => (int) $routine->seats,
                    'detour_radius_km' => (float) ($routine->detour_radius_km ?? 0),
                    'is_active' => (bool) $routine->is_active,
                    'user' => $routine->user ? [
                        'id' => $routine->user->id,
                        'name' => $routine->user->name,
                        'email' => $routine->user->email,
                    ] : null,
                    'days_of_week' => $routine->days_of_week ?? [],
                    'created_at' => $routine->created_at?->toIso8601String(),
                ];
            })
            ->values();

        $recentTrips = RideTrip::query()
            ->with([
                'rideRequest.driverRoutine.user:id,name,email',
                'rideRequest.passengerRoutine.user:id,name,email',
            ])
            ->latest('scheduled_date')
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(static function (RideTrip $trip): array {
                $driverRoutine = $trip->rideRequest?->driverRoutine;
                $passengerRoutine = $trip->rideRequest?->passengerRoutine;
                $driver = $driverRoutine?->user;
                $passenger = $passengerRoutine?->user;

                return [
                    'id' => $trip->id,
                    'status' => $trip->status->value,
                    'status_label' => $trip->status->label(),
                    'scheduled_date' => $trip->scheduled_date?->format('Y-m-d'),
                    'departure_time' => substr((string) $trip->departure_time, 0, 5),
                    'driver_confirmed' => (bool) $trip->driver_confirmed,
                    'passenger_confirmed' => (bool) $trip->passenger_confirmed,
                    'driver' => $driver ? [
                        'id' => $driver->id,
                        'name' => $driver->name,
                        'email' => $driver->email,
                    ] : null,
                    'passenger' => $passenger ? [
                        'id' => $passenger->id,
                        'name' => $passenger->name,
                        'email' => $passenger->email,
                    ] : null,
                    'origin_label' => $trip->rideRequest?->meeting_point_label
                        ?? $driverRoutine?->origin_label
                        ?? 'Origem não informada',
                    'destination_label' => $driverRoutine?->destination_label
                        ?? $passengerRoutine?->destination_label
                        ?? 'Destino não informado',
                ];
            })
            ->values();

        $recentRequests = RideRequest::query()
            ->with([
                'driverRoutine.user:id,name,email',
                'passengerRoutine.user:id,name,email',
            ])
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(static function (RideRequest $rideRequest): array {
                $driverRoutine = $rideRequest->driverRoutine;
                $passengerRoutine = $rideRequest->passengerRoutine;
                $driver = $driverRoutine?->user;
                $passenger = $passengerRoutine?->user;

                return [
                    'id' => $rideRequest->id,
                    'status' => $rideRequest->status->value,
                    'status_label' => $rideRequest->status->label(),
                    'selected_days' => $rideRequest->selected_days ?? [],
                    'estimated_cost_split' => (float) ($rideRequest->estimated_cost_split ?? 0),
                    'meeting_point_label' => $rideRequest->meeting_point_label,
                    'origin_label' => $driverRoutine?->origin_label ?? 'Origem não informada',
                    'destination_label' => $driverRoutine?->destination_label ?? 'Destino não informado',
                    'driver' => $driver ? [
                        'id' => $driver->id,
                        'name' => $driver->name,
                        'email' => $driver->email,
                    ] : null,
                    'passenger' => $passenger ? [
                        'id' => $passenger->id,
                        'name' => $passenger->name,
                        'email' => $passenger->email,
                    ] : null,
                    'created_at' => $rideRequest->created_at?->toIso8601String(),
                ];
            })
            ->values();

        return Inertia::render('Admin/Dashboard', [
            'metrics' => $metrics,
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
                'routine_status' => $routineStatus,
            ],
            'users' => $users,
            'routines' => $routines,
            'recentTrips' => $recentTrips,
            'recentRequests' => $recentRequests,
            'dayOptions' => DayOfWeek::options(),
            'pricingSetting' => PricingSetting::current()->toFrontendArray(),
        ]);
    }

    public function updateUserRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $newRole = UserRole::from($request->validated('role'));

        if ($user->isAdmin() && ! $newRole->isAdmin()) {
            $adminCount = User::query()
                ->where('role', UserRole::ADMIN->value)
                ->count();

            if ($adminCount <= 1) {
                return back()->with('error', 'Não é possível remover o único administrador ativo da plataforma.');
            }
        }

        if ($user->role === $newRole) {
            return back()->with('success', "O usuário {$user->name} já possui o papel {$newRole->label()}.");
        }

        $user->forceFill(['role' => $newRole])->save();

        return back()->with('success', "Papel de {$user->name} atualizado para {$newRole->label()}.");
    }

    public function toggleRoutine(Request $request, Routine $routine): RedirectResponse
    {
        $routine->update([
            'is_active' => ! $routine->is_active,
        ]);

        $statusLabel = $routine->is_active ? 'ativada' : 'pausada';

        return back()->with('success', "Carona \"{$routine->title}\" {$statusLabel} com sucesso.");
    }

    public function updatePricing(UpdatePricingSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $busFareBrl = round((float) $validated['bus_fare_brl'], 2);
        $referenceDistanceKm = round((float) $validated['reference_distance_km'], 3);
        $serviceFeePercent = round((float) $validated['service_fee_percent'], 2);
        $minimumContributionBrl = round((float) $validated['minimum_contribution_brl'], 2);

        $baseRatePerKm = PricingSetting::computeBaseRatePerKm($busFareBrl, $referenceDistanceKm);

        PricingSetting::query()->create([
            'bus_fare_brl' => $busFareBrl,
            'reference_distance_km' => $referenceDistanceKm,
            'base_rate_per_km_brl' => $baseRatePerKm,
            'service_fee_percent' => $serviceFeePercent,
            'minimum_contribution_brl' => $minimumContributionBrl,
            'updated_by_user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Parâmetros de precificação atualizados para novas simulações e viagens.');
    }
}
