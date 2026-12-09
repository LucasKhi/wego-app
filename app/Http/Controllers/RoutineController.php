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
        $vehicleId = $isDriver
            ? ($validated['vehicle_id'] ?? $user->vehicles()->orderBy('id')->value('id'))
            : null;
        $womenOnly = $isDriver
            ? false
            : ((bool) ($validated['women_only'] ?? false) && $user->canUseWomenOnlyFilter());

        $routine = $user->routines()->create([
            ...$validated,
            'vehicle_id' => $vehicleId,
            'time_tolerance_minutes' => $isDriver ? 0 : (int) ($validated['time_tolerance_minutes'] ?? 0),
            'detour_radius_km' => $detourRadiusKm,
            'origin_public_lat' => $masked['lat'],
            'origin_public_lng' => $masked['lng'],
            'is_active' => $validated['is_active'] ?? true,
            'women_only' => $womenOnly,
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
            if (array_key_exists('women_only', $validated)) {
                $validated['women_only'] = (bool) $validated['women_only'] && $request->user()->canUseWomenOnlyFilter();
            }
        } else {
            $validated['time_tolerance_minutes'] = 0;
            $validated['women_only'] = false;

            if (! ($validated['vehicle_id'] ?? $routine->vehicle_id)) {
                $validated['vehicle_id'] = $request->user()->vehicles()->orderBy('id')->value('id');
            }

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
