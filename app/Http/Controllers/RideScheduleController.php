<?php

namespace App\Http\Controllers;

use App\Actions\UpdateRideTripStatusAction;
use App\Enums\DayOfWeek;
use App\Enums\MatchRequestStatus;
use App\Models\RideRequest;
use App\Models\RideTrip;
use App\Services\PrivacyMaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RideScheduleController extends Controller
{
    public function __construct(
        private readonly PrivacyMaskService $privacyMaskService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $rideRequests = RideRequest::query()
            ->with([
                'driverRoutine.user',
                'driverRoutine.vehicle',
                'passengerRoutine.user',
            ])
            ->where(function ($query) use ($user): void {
                $query->whereHas('driverRoutine', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhereHas('passengerRoutine', fn ($q) => $q->where('user_id', $user->id));
            })
            ->latest()
            ->get();

        $formattedRequests = $rideRequests->map(function (RideRequest $rideRequest) use ($user): array {
            $revealExact = $rideRequest->status === MatchRequestStatus::ACCEPTED;

            return [
                'id' => $rideRequest->id,
                'status' => $rideRequest->status->value,
                'status_label' => $rideRequest->status->label(),
                'selected_days' => $rideRequest->selected_days ?? [],
                'meeting_point_label' => $rideRequest->meeting_point_label,
                'meeting_lat' => $rideRequest->meeting_lat,
                'meeting_lng' => $rideRequest->meeting_lng,
                'estimated_cost_split' => $rideRequest->estimated_cost_split,
                'is_driver' => $rideRequest->isDriver($user),
                'requested_by_me' => $rideRequest->requested_by_user_id === $user->id,
                'can_respond' => $user->can('respond', $rideRequest),
                'can_cancel' => $user->can('cancel', $rideRequest),
                'driver_routine' => $this->privacyMaskService->presentRoutine(
                    $rideRequest->driverRoutine,
                    $user,
                    revealExact: $revealExact
                ),
                'passenger_routine' => $this->privacyMaskService->presentRoutine(
                    $rideRequest->passengerRoutine,
                    $user,
                    revealExact: $revealExact
                ),
                'created_at' => $rideRequest->created_at?->toIso8601String(),
            ];
        })->values();

        $trips = RideTrip::query()
            ->with([
                'rideRequest.driverRoutine.user',
                'rideRequest.driverRoutine.vehicle',
                'rideRequest.passengerRoutine.user',
                'reviews' => fn ($q) => $q->where('reviewer_id', $user->id),
            ])
            ->whereHas('rideRequest', function ($query) use ($user): void {
                $query->whereHas('driverRoutine', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhereHas('passengerRoutine', fn ($q) => $q->where('user_id', $user->id));
            })
            ->orderBy('scheduled_date')
            ->orderBy('departure_time')
            ->limit(30)
            ->get()
            ->map(function (RideTrip $trip) use ($user): array {
                $rideRequest = $trip->rideRequest;
                $isDriver = $rideRequest->isDriver($user);
                $counterpart = $trip->counterpartFor($user);

                return [
                    'id' => $trip->id,
                    'ride_request_id' => $trip->ride_request_id,
                    'scheduled_date' => $trip->scheduled_date?->format('Y-m-d'),
                    'departure_time' => substr((string) $trip->departure_time, 0, 5),
                    'driver_confirmed' => $trip->driver_confirmed,
                    'passenger_confirmed' => $trip->passenger_confirmed,
                    'my_confirmed' => $isDriver ? $trip->driver_confirmed : $trip->passenger_confirmed,
                    'is_driver' => $isDriver,
                    'status' => $trip->status->value,
                    'status_label' => $trip->status->label(),
                    'meeting_point_label' => $rideRequest->meeting_point_label,
                    'destination_label' => $rideRequest->driverRoutine->destination_label,
                    'estimated_cost_split' => $rideRequest->estimated_cost_split,
                    'counterpart' => $counterpart ? [
                        'id' => $counterpart->id,
                        'name' => $counterpart->name,
                        'phone' => $counterpart->phone,
                        'rating_avg' => $counterpart->rating_avg,
                    ] : null,
                    'can_confirm' => $user->can('confirm', $trip),
                    'can_cancel' => $user->can('cancel', $trip),
                    'can_complete' => $user->can('complete', $trip),
                    'can_review' => $user->can('review', $trip) && $trip->reviews->isEmpty(),
                    'already_reviewed' => $trip->reviews->isNotEmpty(),
                ];
            })
            ->values();

        return Inertia::render('Rides/Index', [
            'rideRequests' => $formattedRequests,
            'trips' => $trips,
            'dayOptions' => DayOfWeek::options(),
        ]);
    }

    public function confirmTrip(
        Request $request,
        RideTrip $rideTrip,
        UpdateRideTripStatusAction $action
    ): RedirectResponse {
        Gate::authorize('confirm', $rideTrip);

        $action->execute(
            actor: $request->user(),
            rideTrip: $rideTrip,
            action: 'confirm',
            idempotencyKey: $request->header('Idempotency-Key') ?: $request->input('idempotency_key'),
        );

        return back()->with('success', 'Presença na carona confirmada!');
    }

    public function cancelTrip(
        Request $request,
        RideTrip $rideTrip,
        UpdateRideTripStatusAction $action
    ): RedirectResponse {
        Gate::authorize('cancel', $rideTrip);

        $action->execute(
            actor: $request->user(),
            rideTrip: $rideTrip,
            action: 'cancel',
            idempotencyKey: $request->header('Idempotency-Key') ?: $request->input('idempotency_key'),
        );

        return back()->with('success', 'Viagem cancelada.');
    }

    public function completeTrip(
        Request $request,
        RideTrip $rideTrip,
        UpdateRideTripStatusAction $action
    ): RedirectResponse {
        Gate::authorize('complete', $rideTrip);

        $action->execute(
            actor: $request->user(),
            rideTrip: $rideTrip,
            action: 'complete',
            idempotencyKey: $request->header('Idempotency-Key') ?: $request->input('idempotency_key'),
        );

        return back()->with('success', 'Viagem marcada como concluída!');
    }
}
