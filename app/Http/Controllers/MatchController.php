<?php

namespace App\Http\Controllers;

use App\Actions\CreateRideRequestAction;
use App\Actions\RespondRideRequestAction;
use App\Enums\DayOfWeek;
use App\Enums\MatchRequestStatus;
use App\Enums\RoutineType;
use App\Http\Requests\RespondRideRequestRequest;
use App\Http\Requests\StoreRideRequestRequest;
use App\Models\RideRequest;
use App\Models\Routine;
use App\Services\MatchingService;
use App\Services\PrivacyMaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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

        $matches = collect();

        if ($selectedRoutine) {
            Gate::authorize('viewMatches', $selectedRoutine);
            $matches = $this->matchingService->findMatchesForRoutine(
                sourceRoutine: $selectedRoutine,
                viewer: $user,
                maxOriginRadiusKm: $radiusKm,
                maxDestinationRadiusKm: $radiusKm,
            );
        }

        return Inertia::render('Matches/Index', [
            'userRoutines' => $userRoutines->map(
                fn (Routine $r): array => $this->privacyMaskService->presentRoutine($r, $user, revealExact: true)
            )->values(),
            'selectedRoutineId' => $selectedRoutine?->id,
            'radiusKm' => $radiusKm,
            'matches' => $matches,
            'dayOptions' => DayOfWeek::options(),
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
                'estimated_cost_split' => $existingRequest->estimated_cost_split,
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
            ->route('rides.index')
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
