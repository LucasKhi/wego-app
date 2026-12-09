<?php

namespace App\Http\Controllers;

use App\Actions\UpdateRideTripStatusAction;
use App\Enums\DayOfWeek;
use App\Enums\MatchRequestStatus;
use App\Enums\TripStatus;
use App\Models\RideRequest;
use App\Models\RideTrip;
use App\Services\CostSplitService;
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
        private readonly CostSplitService $costSplitService,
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
            $pricing = $rideRequest->toPricingArray();

            return [
                'id' => $rideRequest->id,
                'status' => $rideRequest->status->value,
                'status_label' => $rideRequest->status->label(),
                'selected_days' => $rideRequest->selected_days ?? [],
                'meeting_point_label' => $rideRequest->meeting_point_label,
                'meeting_lat' => $rideRequest->meeting_lat,
                'meeting_lng' => $rideRequest->meeting_lng,
                'dropoff_label' => $rideRequest->dropoff_label ?? $rideRequest->passengerRoutine?->destination_label,
                'estimated_cost_split' => $pricing['total_passenger_brl'],
                'pricing' => $pricing,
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

        $rawTrips = RideTrip::query()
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
            ->get();

        // Preload active sibling trips for driver summaries (grouped by driver_routine_id + scheduled_date)
        $driverRoutineIds = $rawTrips
            ->filter(fn (RideTrip $t): bool => $t->rideRequest?->isDriver($user) ?? false)
            ->map(fn (RideTrip $t): int => (int) $t->rideRequest->driver_routine_id)
            ->unique()
            ->values()
            ->all();

        $driverDates = $rawTrips
            ->filter(fn (RideTrip $t): bool => $t->rideRequest?->isDriver($user) ?? false)
            ->map(fn (RideTrip $t): ?string => $t->scheduled_date?->format('Y-m-d'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $driverSummariesByKey = [];
        if ($driverRoutineIds !== [] && $driverDates !== []) {
            $siblingTrips = RideTrip::query()
                ->with(['rideRequest.passengerRoutine.user'])
                ->whereIn('scheduled_date', $driverDates)
                ->where('status', '!=', TripStatus::CANCELLED->value)
                ->whereHas('rideRequest', fn ($q) => $q->whereIn('driver_routine_id', $driverRoutineIds))
                ->get();

            $grouped = $siblingTrips->groupBy(
                fn (RideTrip $t): string => "{$t->rideRequest->driver_routine_id}|{$t->scheduled_date?->format('Y-m-d')}"
            );

            foreach ($grouped as $key => $groupTrips) {
                $passengers = [];
                $charges = [];
                $driverRouteDistanceKm = null;

                foreach ($groupTrips as $groupTrip) {
                    $tripPricing = $groupTrip->toPricingArray();
                    if ($driverRouteDistanceKm === null && $tripPricing['driver_route_distance_km'] !== null) {
                        $driverRouteDistanceKm = $tripPricing['driver_route_distance_km'];
                    }

                    $charges[] = $tripPricing;
                    $passengers[] = [
                        'name' => $groupTrip->rideRequest?->passengerRoutine?->user?->name ?? 'Passageiro',
                        'shared_distance_km' => $tripPricing['shared_distance_km'],
                        'base_contribution_brl' => $tripPricing['base_contribution_brl'],
                        'service_fee_brl' => $tripPricing['service_fee_brl'],
                        'total_passenger_brl' => $tripPricing['total_passenger_brl'],
                    ];
                }

                $distribution = $this->costSplitService->summarizeFinancialDistribution($charges);

                $driverSummariesByKey[$key] = [
                    'driver_route_distance_km' => $driverRouteDistanceKm,
                    'passengers_count' => $distribution['passengers_count'],
                    'passengers' => $passengers,
                    'driver_total_brl' => $distribution['driver_total_brl'],
                    'app_total_brl' => $distribution['app_total_brl'],
                    'total_collected_brl' => $distribution['total_collected_brl'],
                ];
            }
        }

        $trips = $rawTrips->map(function (RideTrip $trip) use ($user, $driverSummariesByKey): array {
            $rideRequest = $trip->rideRequest;
            $isDriver = $rideRequest->isDriver($user);
            $counterpart = $trip->counterpartFor($user);
            $pricing = $trip->toPricingArray();
            $dateStr = $trip->scheduled_date?->format('Y-m-d');
            $summaryKey = "{$rideRequest->driver_routine_id}|{$dateStr}";

            return [
                'id' => $trip->id,
                'ride_request_id' => $trip->ride_request_id,
                'scheduled_date' => $dateStr,
                'departure_time' => substr((string) $trip->departure_time, 0, 5),
                'driver_confirmed' => $trip->driver_confirmed,
                'passenger_confirmed' => $trip->passenger_confirmed,
                'my_confirmed' => $isDriver ? $trip->driver_confirmed : $trip->passenger_confirmed,
                'is_driver' => $isDriver,
                'status' => $trip->status->value,
                'status_label' => $trip->status->label(),
                'meeting_point_label' => $rideRequest->meeting_point_label,
                'destination_label' => $rideRequest->dropoff_label ?? $rideRequest->driverRoutine->destination_label,
                'estimated_cost_split' => $pricing['total_passenger_brl'],
                'pricing' => $pricing,
                'driver_trip_summary' => $isDriver
                    ? ($driverSummariesByKey[$summaryKey] ?? [
                        'driver_route_distance_km' => $pricing['driver_route_distance_km'],
                        'passengers_count' => 0,
                        'passengers' => [],
                        'driver_total_brl' => 0.0,
                        'app_total_brl' => 0.0,
                        'total_collected_brl' => 0.0,
                    ])
                    : null,
                'counterpart' => $counterpart ? [
                    'id' => $counterpart->id,
                    'name' => $counterpart->name,
                    'phone' => $counterpart->phone,
                    'rating_avg' => $counterpart->rating_avg,
                ] : null,
                'can_confirm' => $user->can('confirm', $trip),
                'can_arrive' => $user->can('arrive', $trip),
                'can_board' => $user->can('board', $trip),
                'can_cancel' => $user->can('cancel', $trip),
                'can_complete' => $user->can('complete', $trip),
                'can_review' => $user->can('review', $trip) && $trip->reviews->isEmpty(),
                'already_reviewed' => $trip->reviews->isNotEmpty(),
                'boarding_code' => $isDriver ? null : $trip->boarding_code,
            ];
        })->values();

        return Inertia::render('Rides/Index', [
            'rideRequests' => $formattedRequests,
            'trips' => $trips,
            'dayOptions' => DayOfWeek::options(),
        ]);
    }

    public function showRequest(Request $request, RideRequest $rideRequest): Response
    {
        $user = $request->user();
        abort_unless($rideRequest->isParticipant($user) || $user->isAdmin(), 403);

        $rideRequest->load([
            'driverRoutine.user',
            'driverRoutine.vehicle',
            'passengerRoutine.user',
            'trips' => fn ($q) => $q->orderBy('scheduled_date')->orderBy('departure_time'),
        ]);

        $revealExact = $rideRequest->status === MatchRequestStatus::ACCEPTED;
        $pricing = $rideRequest->toPricingArray();
        $todayStr = today()->toDateString();

        $nextTrip = $rideRequest->trips
            ->first(fn (RideTrip $t): bool => $t->status !== TripStatus::CANCELLED && $t->scheduled_date?->format('Y-m-d') >= $todayStr)
            ?? $rideRequest->trips->first(fn (RideTrip $t): bool => $t->status !== TripStatus::CANCELLED)
            ?? $rideRequest->trips->first();

        $vehicle = $revealExact ? $rideRequest->driverRoutine?->vehicle : null;

        return Inertia::render('Rides/RequestStatus', [
            'rideRequest' => [
                'id' => $rideRequest->id,
                'status' => $rideRequest->status->value,
                'status_label' => $rideRequest->status->label(),
                'selected_days' => $rideRequest->selected_days ?? [],
                'meeting_point_label' => $rideRequest->meeting_point_label,
                'meeting_lat' => $rideRequest->meeting_lat,
                'meeting_lng' => $rideRequest->meeting_lng,
                'dropoff_label' => $rideRequest->dropoff_label ?? $rideRequest->passengerRoutine?->destination_label,
                'created_at' => $rideRequest->created_at?->toIso8601String(),
                'responded_at' => $rideRequest->responded_at?->toIso8601String(),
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
                'vehicle' => $vehicle ? [
                    'model' => $vehicle->model,
                    'color' => $vehicle->color,
                    'plate' => $vehicle->plate,
                    'default_seats' => $vehicle->default_seats,
                ] : null,
                'estimated_cost_split' => $pricing['total_passenger_brl'],
                'pricing' => $pricing,
                'next_trip_id' => $rideRequest->status === MatchRequestStatus::ACCEPTED ? $nextTrip?->id : null,
            ],
            'dayOptions' => DayOfWeek::options(),
        ]);
    }

    public function showTrip(Request $request, RideTrip $rideTrip): Response
    {
        Gate::authorize('view', $rideTrip);

        $user = $request->user();
        $rideTrip->load([
            'rideRequest.driverRoutine.user',
            'rideRequest.driverRoutine.vehicle',
            'rideRequest.passengerRoutine.user',
            'reviews',
        ]);

        if ($rideTrip->boarding_code === null && ! $rideTrip->status->isFinal()) {
            $rideTrip->forceFill([
                'boarding_code' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
            ])->save();
        }

        $rideRequest = $rideTrip->rideRequest;
        $driverRoutine = $rideRequest->driverRoutine;
        $passengerRoutine = $rideRequest->passengerRoutine;
        $isDriver = $rideRequest->isDriver($user);
        $counterpart = $rideTrip->counterpartFor($user);
        $pricing = $rideTrip->toPricingArray();
        $dateStr = $rideTrip->scheduled_date?->format('Y-m-d');

        // Load all active trips for this driver routine on this date (driver + all passengers)
        $siblingTrips = RideTrip::query()
            ->with(['rideRequest.passengerRoutine.user'])
            ->where('scheduled_date', $dateStr)
            ->where('status', '!=', TripStatus::CANCELLED->value)
            ->whereHas('rideRequest', fn ($q) => $q->where('driver_routine_id', $rideRequest->driver_routine_id))
            ->orderBy('id')
            ->get();

        $participants = [];
        $driverUser = $driverRoutine?->user;
        if ($driverUser) {
            $participants[] = [
                'id' => $driverUser->id,
                'name' => $driverUser->name,
                'role_label' => 'Motorista',
                'rating_avg' => $driverUser->rating_avg,
                'is_me' => $driverUser->id === $user->id,
                'is_driver' => true,
                'phone' => $driverUser->phone,
            ];
        }

        $summaryPassengers = [];
        $summaryCharges = [];
        $driverRouteDistanceKm = $pricing['driver_route_distance_km'];

        foreach ($siblingTrips as $siblingTrip) {
            $passengerUser = $siblingTrip->rideRequest?->passengerRoutine?->user;
            if ($passengerUser) {
                $participants[] = [
                    'id' => $passengerUser->id,
                    'name' => $passengerUser->name,
                    'role_label' => 'Passageiro',
                    'rating_avg' => $passengerUser->rating_avg,
                    'is_me' => $passengerUser->id === $user->id,
                    'is_driver' => false,
                    'phone' => $passengerUser->phone,
                    'trip_id' => $siblingTrip->id,
                    'status' => $siblingTrip->status->value,
                    'status_label' => $siblingTrip->status->label(),
                ];
            }

            if ($isDriver) {
                $siblingPricing = $siblingTrip->toPricingArray();
                if ($driverRouteDistanceKm === null && $siblingPricing['driver_route_distance_km'] !== null) {
                    $driverRouteDistanceKm = $siblingPricing['driver_route_distance_km'];
                }
                $summaryCharges[] = $siblingPricing;
                $summaryPassengers[] = [
                    'name' => $passengerUser?->name ?? 'Passageiro',
                    'shared_distance_km' => $siblingPricing['shared_distance_km'],
                    'base_contribution_brl' => $siblingPricing['base_contribution_brl'],
                    'service_fee_brl' => $siblingPricing['service_fee_brl'],
                    'total_passenger_brl' => $siblingPricing['total_passenger_brl'],
                ];
            }
        }

        $driverTripSummary = null;
        if ($isDriver) {
            $distribution = $this->costSplitService->summarizeFinancialDistribution($summaryCharges);
            $driverTripSummary = [
                'driver_route_distance_km' => $driverRouteDistanceKm,
                'passengers_count' => $distribution['passengers_count'],
                'passengers' => $summaryPassengers,
                'driver_total_brl' => $distribution['driver_total_brl'],
                'app_total_brl' => $distribution['app_total_brl'],
                'total_collected_brl' => $distribution['total_collected_brl'],
            ];
        }

        $vehicle = $driverRoutine?->vehicle;
        $alreadyReviewed = $rideTrip->reviews->contains('reviewer_id', $user->id);

        return Inertia::render('Rides/TripFlow', [
            'trip' => [
                'id' => $rideTrip->id,
                'ride_request_id' => $rideTrip->ride_request_id,
                'scheduled_date' => $dateStr,
                'departure_time' => substr((string) $rideTrip->departure_time, 0, 5),
                'status' => $rideTrip->status->value,
                'status_label' => $rideTrip->status->label(),
                'driver_confirmed' => $rideTrip->driver_confirmed,
                'passenger_confirmed' => $rideTrip->passenger_confirmed,
                'my_confirmed' => $isDriver ? $rideTrip->driver_confirmed : $rideTrip->passenger_confirmed,
                'is_driver' => $isDriver,
                'boarding_code' => $isDriver ? null : $rideTrip->boarding_code,
                'arrived_at' => $rideTrip->arrived_at?->toIso8601String(),
                'boarded_at' => $rideTrip->boarded_at?->toIso8601String(),
                'completed_at' => $rideTrip->completed_at?->toIso8601String(),
                'cancelled_at' => $rideTrip->cancelled_at?->toIso8601String(),
                'meeting_point_label' => $rideRequest->meeting_point_label,
                'destination_label' => $rideRequest->dropoff_label ?? $passengerRoutine?->destination_label ?? $driverRoutine?->destination_label,
                'origin' => [
                    'label' => $driverRoutine?->origin_label,
                    'lat' => $driverRoutine?->origin_lat,
                    'lng' => $driverRoutine?->origin_lng,
                ],
                'meeting_point' => [
                    'label' => $rideRequest->meeting_point_label,
                    'lat' => $rideRequest->meeting_lat ?? $passengerRoutine?->origin_lat ?? $driverRoutine?->origin_lat,
                    'lng' => $rideRequest->meeting_lng ?? $passengerRoutine?->origin_lng ?? $driverRoutine?->origin_lng,
                ],
                'destination' => [
                    'label' => $rideRequest->dropoff_label ?? $passengerRoutine?->destination_label ?? $driverRoutine?->destination_label,
                    'lat' => $passengerRoutine?->destination_lat ?? $driverRoutine?->destination_lat,
                    'lng' => $passengerRoutine?->destination_lng ?? $driverRoutine?->destination_lng,
                ],
                'driver_destination' => [
                    'label' => $driverRoutine?->destination_label,
                    'lat' => $driverRoutine?->destination_lat,
                    'lng' => $driverRoutine?->destination_lng,
                ],
                'vehicle' => $vehicle ? [
                    'model' => $vehicle->model,
                    'color' => $vehicle->color,
                    'plate' => $vehicle->plate,
                    'default_seats' => $vehicle->default_seats,
                ] : null,
                'participants' => $participants,
                'counterpart' => $counterpart ? [
                    'id' => $counterpart->id,
                    'name' => $counterpart->name,
                    'phone' => $counterpart->phone,
                    'rating_avg' => $counterpart->rating_avg,
                    'trips_count' => $counterpart->trips_count,
                ] : null,
                'estimated_cost_split' => $pricing['total_passenger_brl'],
                'pricing' => $pricing,
                'driver_trip_summary' => $driverTripSummary,
                'can_confirm' => $user->can('confirm', $rideTrip),
                'can_arrive' => $user->can('arrive', $rideTrip),
                'can_board' => $user->can('board', $rideTrip),
                'can_complete' => $user->can('complete', $rideTrip),
                'can_cancel' => $user->can('cancel', $rideTrip),
                'can_review' => $user->can('review', $rideTrip) && ! $alreadyReviewed,
                'already_reviewed' => $alreadyReviewed,
            ],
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

    public function markArrived(
        Request $request,
        RideTrip $rideTrip,
        UpdateRideTripStatusAction $action
    ): RedirectResponse {
        Gate::authorize('arrive', $rideTrip);

        $action->execute(
            actor: $request->user(),
            rideTrip: $rideTrip,
            action: 'arrive',
            idempotencyKey: $request->header('Idempotency-Key') ?: $request->input('idempotency_key'),
        );

        return back()->with('success', 'Chegada ao ponto informada! Aguardando código de embarque.');
    }

    public function confirmBoarding(
        Request $request,
        RideTrip $rideTrip,
        UpdateRideTripStatusAction $action
    ): RedirectResponse {
        Gate::authorize('board', $rideTrip);

        $validated = $request->validate(
            [
                'boarding_code' => ['nullable', 'digits:4'],
            ],
            [
                'boarding_code.digits' => 'O código de embarque deve conter exatamente 4 dígitos numéricos.',
            ],
            [
                'boarding_code' => 'código de embarque',
            ]
        );

        $action->execute(
            actor: $request->user(),
            rideTrip: $rideTrip,
            action: 'board',
            idempotencyKey: $request->header('Idempotency-Key') ?: $request->input('idempotency_key'),
            boardingCode: $validated['boarding_code'] ?? null,
        );

        return back()->with('success', 'Embarque confirmado! Boa viagem.');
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
