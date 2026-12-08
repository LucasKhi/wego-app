<?php

namespace App\Http\Controllers;

use App\Enums\DayOfWeek;
use App\Enums\RoutineType;
use App\Http\Requests\StoreRoutineRequest;
use App\Http\Requests\UpdateRoutineRequest;
use App\Models\Routine;
use App\Services\PrivacyMaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RoutineController extends Controller
{
    public function __construct(
        private readonly PrivacyMaskService $privacyMaskService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $routines = $user->routines()
            ->with('vehicle')
            ->latest()
            ->get()
            ->map(fn (Routine $routine): array => $this->privacyMaskService->presentRoutine($routine, $user, revealExact: true));

        return Inertia::render('Routines/Index', [
            'routines' => $routines,
            'dayOptions' => DayOfWeek::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Routines/Create', [
            'vehicles' => $user->vehicles()->get(['id', 'model', 'color', 'plate', 'default_seats']),
            'dayOptions' => DayOfWeek::options(),
            'routineTypes' => array_map(
                static fn (RoutineType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                    'short' => $type->shortLabel(),
                ],
                RoutineType::cases()
            ),
            'defaultCenter' => [
                'lat' => -20.3155,
                'lng' => -40.3128,
            ],
            'detourConfig' => [
                'min' => (float) config('wego.detour.min_km', 0),
                'max' => (float) config('wego.detour.max_km', 50),
                'default' => (float) config('wego.detour.default_driver_km', 3),
            ],
        ]);
    }

    public function store(StoreRoutineRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $originLat = (float) $validated['origin_lat'];
        $originLng = (float) $validated['origin_lng'];
        $masked = $this->privacyMaskService->maskCoordinates($originLat, $originLng, "user:{$user->id}");

        $isDriver = ($validated['role_in_routine'] ?? null) === RoutineType::DRIVER->value;
        $detourRadiusKm = $isDriver
            ? round((float) ($validated['detour_radius_km'] ?? config('wego.detour.default_driver_km', 3)), 2)
            : 0.0;

        $routine = $user->routines()->create([
            ...$validated,
            'vehicle_id' => $isDriver ? ($validated['vehicle_id'] ?? null) : null,
            'time_tolerance_minutes' => $isDriver ? 0 : (int) ($validated['time_tolerance_minutes'] ?? 0),
            'detour_radius_km' => $detourRadiusKm,
            'origin_public_lat' => $masked['lat'],
            'origin_public_lng' => $masked['lng'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()
            ->route('routines.index')
            ->with('success', "Rotina \"{$routine->title}\" criada com sucesso.");
    }

    public function update(UpdateRoutineRequest $request, Routine $routine): RedirectResponse
    {
        $validated = $request->validated();

        $effectiveRole = $validated['role_in_routine'] ?? $routine->role_in_routine->value;

        if ($effectiveRole === RoutineType::PASSENGER->value) {
            $validated['detour_radius_km'] = 0.0;
            $validated['vehicle_id'] = null;
        } else {
            $validated['time_tolerance_minutes'] = 0;

            if (array_key_exists('detour_radius_km', $validated)) {
                $validated['detour_radius_km'] = $validated['detour_radius_km'] !== null
                    ? round((float) $validated['detour_radius_km'], 2)
                    : (float) ($routine->detour_radius_km ?? config('wego.detour.default_driver_km', 3));
            }
        }

        if (isset($validated['origin_lat'], $validated['origin_lng'])) {
            $masked = $this->privacyMaskService->maskCoordinates(
                (float) $validated['origin_lat'],
                (float) $validated['origin_lng'],
                "user:{$routine->user_id}:routine:{$routine->id}"
            );
            $validated['origin_public_lat'] = $masked['lat'];
            $validated['origin_public_lng'] = $masked['lng'];
        }

        $routine->update($validated);

        return redirect()
            ->route('routines.index')
            ->with('success', 'Rotina atualizada.');
    }

    public function toggleActive(Request $request, Routine $routine): RedirectResponse
    {
        Gate::authorize('update', $routine);

        $routine->update([
            'is_active' => ! $routine->is_active,
        ]);

        return back()->with(
            'success',
            $routine->is_active ? 'Rotina reativada para combinações.' : 'Rotina pausada.'
        );
    }

    public function destroy(Request $request, Routine $routine): RedirectResponse
    {
        Gate::authorize('delete', $routine);

        $routine->delete();

        return redirect()
            ->route('routines.index')
            ->with('success', 'Rotina removida.');
    }
}
