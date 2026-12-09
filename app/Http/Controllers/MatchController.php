<?php

namespace App\Http\Controllers;

use App\Actions\CreateRideRequestAction;
use App\Actions\RespondRideRequestAction;
use App\Enums\DayOfWeek;
use App\Enums\MatchRequestStatus;
use App\Enums\RoutineType;
use App\Http\Requests\RespondRideRequestRequest;
use App\Http\Requests\StoreImmediateRideRequestRequest;
use App\Http\Requests\StoreRideRequestRequest;
use App\Models\RideRequest;
use App\Models\Routine;
use App\Services\MatchingService;
use App\Services\PrivacyMaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MatchController extends Controller
{
    public function __construct(
        private readonly MatchingService $matchingService,
        private readonly PrivacyMaskService $privacyMaskService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $userRoutines = $user->routines()->active()->with('vehicle')->latest()->get();

        $selectedRoutineId = $request->integer('routine_id');
        /** @var Routine|null $selectedRoutine */
        $selectedRoutine = $selectedRoutineId
            ? $userRoutines->firstWhere('id', $selectedRoutineId)
            : $userRoutines->first();

        $radiusKm = $request->filled('radius_km')
            ? (float) $request->input('radius_km')
            : (float) config('wego.matching.default_origin_radius_km', 5.0);

        $womenOnly = $user->canUseWomenOnlyFilter() && (
            $request->has('women_only')
                ? $request->boolean('women_only')
                : (bool) ($selectedRoutine?->women_only ?? false)
        );

        $matches = collect();

        if ($selectedRoutine) {
            Gate::authorize('viewMatches', $selectedRoutine);
            $matches = $this->matchingService->findMatchesForRoutine(
                sourceRoutine: $selectedRoutine,
                viewer: $user,
                maxOriginRadiusKm: $radiusKm,
                maxDestinationRadiusKm: $radiusKm,
                womenOnly: $womenOnly,
            );
        }

        return Inertia::render('Matches/Index', [
            'userRoutines' => $userRoutines->map(
                fn (Routine $r): array => $this->privacyMaskService->presentRoutine($r, $user, revealExact: true)
            )->values(),
            'selectedRoutineId' => $selectedRoutine?->id,
            'radiusKm' => $radiusKm,
            'womenOnly' => $womenOnly,
            'matches' => $matches,
            'dayOptions' => DayOfWeek::options(),
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'origin_lat' => ['required', 'numeric', 'between:-90,90'],
            'origin_lng' => ['required', 'numeric', 'between:-180,180'],
            'destination_lat' => ['required', 'numeric', 'between:-90,90'],
            'destination_lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:15'],
            'departure_time' => ['nullable', 'date_format:H:i'],
            'time_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'days' => ['nullable', 'array', 'max:7'],
            'days.*' => [Rule::enum(DayOfWeek::class)],
            'women_only' => ['nullable', 'boolean'],
        ]);

        $matches = $this->matchingService->findMatchesForCoordinates(
            viewer: $request->user(),
            originLat: (float) $validated['origin_lat'],
            originLng: (float) $validated['origin_lng'],
            destinationLat: (float) $validated['destination_lat'],
            destinationLng: (float) $validated['destination_lng'],
            departureTime: isset($validated['departure_time']) && $validated['departure_time'] !== ''
                ? (string) $validated['departure_time']
                : null,
            timeToleranceMinutes: array_key_exists('time_tolerance_minutes', $validated) && $validated['time_tolerance_minutes'] !== null
                ? (int) $validated['time_tolerance_minutes']
                : null,
            days: isset($validated['days']) && is_array($validated['days']) && $validated['days'] !== []
                ? array_values(array_unique($validated['days']))
                : null,
            womenOnly: $request->boolean('women_only') && $request->user()->canUseWomenOnlyFilter(),
        );

        $formatted = $matches->map(static function (array $item): array {
            $candidate = $item['candidate_routine'] ?? [];
            $pickupDetourKm = round((float) ($item['pickup_detour_km'] ?? 0.0), 2);
            $dropoffDetourKm = round((float) ($item['dropoff_detour_km'] ?? 0.0), 2);

            return [
                'id' => $candidate['id'] ?? null,
                'title' => $candidate['title'] ?? '',
                'departure_time' => $candidate['departure_time'] ?? '',
                'time_tolerance_minutes' => (int) ($candidate['time_tolerance_minutes'] ?? 0),
                'days_of_week' => $candidate['days_of_week'] ?? [],
                'seats' => (int) ($candidate['seats'] ?? 0),
                'available_seats' => (int) ($item['available_seats'] ?? $candidate['available_seats'] ?? 0),
                'detour_radius_km' => (float) ($item['driver_detour_radius_km'] ?? $candidate['detour_radius_km'] ?? 0.0),
                'origin_label' => $candidate['origin_label'] ?? '',
                'destination_label' => $candidate['destination_label'] ?? '',
                'origin_distance_km' => $pickupDetourKm,
                'destination_distance_km' => $dropoffDetourKm,
                'pickup_detour_km' => $pickupDetourKm,
                'dropoff_detour_km' => $dropoffDetourKm,
                'compatibility_score' => (int) ($item['compatibility_score'] ?? 0),
                'suggested_meeting_point' => $item['suggested_meeting_point'] ?? null,
                'cost_split' => $item['cost_split'] ?? null,
                'user' => isset($candidate['user']) && is_array($candidate['user']) ? [
                    'id' => $candidate['user']['id'] ?? null,
                    'name' => $candidate['user']['name'] ?? '',
                    'rating_avg' => $candidate['user']['rating_avg'] ?? null,
                    'is_verified' => (bool) ($candidate['user']['is_verified'] ?? false),
                ] : null,
                'vehicle' => isset($candidate['vehicle']) && is_array($candidate['vehicle']) ? [
                    'model' => $candidate['vehicle']['model'] ?? null,
                    'color' => $candidate['vehicle']['color'] ?? null,
                ] : null,
            ];
        })->values();

        return response()->json([
            'count' => $formatted->count(),
            'matches' => $formatted,
        ]);
    }

    public function show(Request $request, Routine $routine): Response
    {
        Gate::authorize('view', $routine);

        $user = $request->user();
        $oppositeRole = $routine->role_in_routine->opposite();

        $sourceRoutine = null;
        if ($request->filled('source_routine_id')) {
            $sourceRoutine = $user->routines()
                ->whereKey($request->integer('source_routine_id'))
                ->where('role_in_routine', $oppositeRole->value)
                ->first();
        }

        if (! $sourceRoutine) {
            $sourceRoutine = $user->routines()
                ->active()
                ->where('role_in_routine', $oppositeRole->value)
                ->latest()
                ->first();
        }

        abort_if(! $sourceRoutine, 404, 'Crie uma rotina compatível antes de visualizar detalhes desta carona.');

        $driverRoutine = $routine->role_in_routine === RoutineType::DRIVER ? $routine : $sourceRoutine;
        $passengerRoutine = $routine->role_in_routine === RoutineType::PASSENGER ? $routine : $sourceRoutine;

        $evaluation = $this->matchingService->evaluatePair(
            driverRoutine: $driverRoutine,
            passengerRoutine: $passengerRoutine,
            maxOriginRadiusKm: (float) config('wego.matching.max_radius_km', 15.0),
            maxDestinationRadiusKm: (float) config('wego.matching.max_radius_km', 15.0),
        );

        $existingRequest = RideRequest::query()
            ->where('driver_routine_id', $driverRoutine->id)
            ->where('passenger_routine_id', $passengerRoutine->id)
            ->whereIn('status', [MatchRequestStatus::PENDING->value, MatchRequestStatus::ACCEPTED->value])
            ->latest()
            ->first();

        $existingPricing = $existingRequest?->toPricingArray();
        if ($existingRequest && is_array($existingRequest->pricing_snapshot) && $existingRequest->pricing_snapshot !== []) {
            $evaluation['cost_split'] = array_merge(
                $evaluation['cost_split'],
                $existingRequest->pricing_snapshot,
                $existingPricing ?? [],
                [
                    'per_person_per_trip_brl' => $existingPricing['total_passenger_brl'] ?? $existingRequest->estimated_cost_split,
                    'total_trip_cost_brl' => $existingPricing['total_passenger_brl'] ?? $existingRequest->estimated_cost_split,
                ]
            );
        }

        $revealExact = $this->privacyMaskService->canRevealExact($routine, $user, $existingRequest);

        return Inertia::render('Matches/Show', [
            'sourceRoutine' => $this->privacyMaskService->presentRoutine($sourceRoutine, $user, revealExact: true),
            'targetRoutine' => $this->privacyMaskService->presentRoutine($routine, $user, revealExact: $revealExact),
            'evaluation' => $evaluation,
            'existingRequest' => $existingRequest ? [
                'id' => $existingRequest->id,
                'status' => $existingRequest->status->value,
                'status_label' => $existingRequest->status->label(),
                'selected_days' => $existingRequest->selected_days,
                'meeting_point_label' => $existingRequest->meeting_point_label,
                'meeting_lat' => $existingRequest->meeting_lat,
                'meeting_lng' => $existingRequest->meeting_lng,
                'dropoff_label' => $existingRequest->dropoff_label ?? $passengerRoutine->destination_label,
                'estimated_cost_split' => $existingPricing['total_passenger_brl'] ?? $existingRequest->estimated_cost_split,
                'pricing' => $existingPricing,
                'requested_by_me' => $existingRequest->requested_by_user_id === $user->id,
            ] : null,
            'dayOptions' => DayOfWeek::options(),
        ]);
    }

    public function storeRequest(
        StoreRideRequestRequest $request,
        CreateRideRequestAction $action
    ): RedirectResponse {
        $result = $action->execute(
            actor: $request->user(),
            data: $request->validated(),
            idempotencyKey: $request->idempotencyKey(),
        );

        return redirect()
            ->route('ride-requests.show', $result['ride_request'])
            ->with(
                'success',
                $result['replayed']
                    ? 'Solicitação já registrada anteriormente.'
                    : 'Solicitação de carona enviada com sucesso!'
            );
    }

    public function storeImmediateRequest(
        StoreImmediateRideRequestRequest $request,
        CreateRideRequestAction $action
    ): RedirectResponse {
        $validated = $request->validated();
        $user = $request->user();

        /** @var Routine $driverRoutine */
        $driverRoutine = Routine::query()
            ->active()
            ->findOrFail((int) $validated['driver_routine_id']);

        if ($driverRoutine->role_in_routine !== RoutineType::DRIVER) {
            throw ValidationException::withMessages([
                'driver_routine_id' => 'A rotina selecionada não é uma oferta de carona de motorista.',
            ]);
        }

        if ($driverRoutine->user_id === $user->id) {
            throw ValidationException::withMessages([
                'driver_routine_id' => 'Você não pode solicitar carona para a sua própria rotina.',
            ]);
        }

        $driverDays = array_values($driverRoutine->days_of_week ?? []);
        $requestedDays = isset($validated['selected_days']) && is_array($validated['selected_days']) && $validated['selected_days'] !== []
            ? array_values(array_unique($validated['selected_days']))
            : $driverDays;
        $selectedDays = array_values(array_intersect($driverDays, $requestedDays));

        if ($selectedDays === []) {
            throw ValidationException::withMessages([
                'selected_days' => 'Selecione ao menos um dia em comum com os dias da rotina do motorista.',
            ]);
        }

        $originLabel = trim((string) $validated['origin_label']);
        $originLat = (float) $validated['origin_lat'];
        $originLng = (float) $validated['origin_lng'];
        $destinationLabel = trim((string) $validated['destination_label']);
        $destinationLat = (float) $validated['destination_lat'];
        $destinationLng = (float) $validated['destination_lng'];

        $departureTime = isset($validated['departure_time']) && $validated['departure_time'] !== ''
            ? (string) $validated['departure_time']
            : substr((string) $driverRoutine->departure_time, 0, 5);
        $tolerance = array_key_exists('time_tolerance_minutes', $validated) && $validated['time_tolerance_minutes'] !== null
            ? (int) $validated['time_tolerance_minutes']
            : 20;

        $passengerRoutine = $user->routines()
            ->active()
            ->forRole(RoutineType::PASSENGER)
            ->whereBetween('origin_lat', [$originLat - 0.0005, $originLat + 0.0005])
            ->whereBetween('origin_lng', [$originLng - 0.0005, $originLng + 0.0005])
            ->whereBetween('destination_lat', [$destinationLat - 0.0005, $destinationLat + 0.0005])
            ->whereBetween('destination_lng', [$destinationLng - 0.0005, $destinationLng + 0.0005])
            ->get()
            ->first(static function (Routine $candidate) use ($departureTime, $tolerance, $selectedDays): bool {
                if (substr((string) $candidate->departure_time, 0, 5) !== $departureTime) {
                    return false;
                }

                if ((int) $candidate->time_tolerance_minutes < $tolerance) {
                    return false;
                }

                return array_diff($selectedDays, $candidate->days_of_week ?? []) === [];
            });

        $womenOnly = (bool) ($validated['women_only'] ?? false) && $user->canUseWomenOnlyFilter();

        if (! $passengerRoutine) {
            $maskedOrigin = $this->privacyMaskService->maskCoordinates(
                $originLat,
                $originLng,
                "user:{$user->id}:immediate:{$originLat}:{$originLng}"
            );

            $originShort = trim(explode(',', $originLabel)[0] ?? $originLabel);
            $destShort = trim(explode(',', $destinationLabel)[0] ?? $destinationLabel);
            $title = mb_substr("{$originShort} → {$destShort}", 0, 120);

            $passengerRoutine = $user->routines()->create([
                'title' => $title !== '' ? $title : 'Solicitação imediata',
                'role_in_routine' => RoutineType::PASSENGER,
                'origin_label' => $originLabel,
                'origin_lat' => $originLat,
                'origin_lng' => $originLng,
                'origin_public_lat' => $maskedOrigin['lat'],
                'origin_public_lng' => $maskedOrigin['lng'],
                'destination_label' => $destinationLabel,
                'destination_lat' => $destinationLat,
                'destination_lng' => $destinationLng,
                'days_of_week' => $selectedDays,
                'departure_time' => $departureTime.':00',
                'time_tolerance_minutes' => $tolerance,
                'detour_radius_km' => 0.0,
                'seats' => 1,
                'is_active' => true,
                'women_only' => $womenOnly,
            ]);
        } elseif ($womenOnly && ! $passengerRoutine->women_only) {
            $passengerRoutine->update(['women_only' => true]);
        }

        $result = $action->execute(
            actor: $user,
            data: [
                'driver_routine_id' => $driverRoutine->id,
                'passenger_routine_id' => $passengerRoutine->id,
                'selected_days' => $selectedDays,
                'meeting_point_label' => $originLabel,
                'meeting_lat' => $originLat,
                'meeting_lng' => $originLng,
            ],
            idempotencyKey: $request->idempotencyKey(),
        );

        return redirect()
            ->route('ride-requests.show', $result['ride_request'])
            ->with(
                'success',
                $result['replayed']
                    ? 'Solicitação já registrada anteriormente.'
                    : 'Solicitação de carona enviada com sucesso!'
            );
    }

    public function respond(
        RespondRideRequestRequest $request,
        RideRequest $rideRequest,
        RespondRideRequestAction $action
    ): RedirectResponse {
        $decision = (string) $request->validated('decision');

        $action->execute(
            actor: $request->user(),
            rideRequest: $rideRequest,
            decision: $decision,
            idempotencyKey: $request->idempotencyKey(),
        );

        $message = match ($decision) {
            'accept' => 'Carona aceita! As viagens recorrentes foram agendadas.',
            'reject' => 'Solicitação recusada.',
            'cancel' => 'Solicitação cancelada.',
        };

        return back()->with('success', $message);
    }
}
