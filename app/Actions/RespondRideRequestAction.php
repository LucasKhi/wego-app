<?php

namespace App\Actions;

use App\Enums\DayOfWeek;
use App\Enums\MatchRequestStatus;
use App\Enums\TripStatus;
use App\Models\RideRequest;
use App\Models\RideTrip;
use App\Models\Routine;
use App\Models\User;
use App\Services\IdempotencyService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class RespondRideRequestAction
{
    public function __construct(
        private readonly IdempotencyService $idempotencyService,
    ) {}

    /**
     * Responds to a ride request (accept, reject, or cancel) with MySQL row locks
     * preventing race conditions and seat overbooking.
     *
     * @param  'accept'|'reject'|'cancel'  $decision
     * @return array{ride_request: RideRequest, replayed: bool}
     */
    public function execute(
        User $actor,
        RideRequest $rideRequest,
        string $decision,
        ?string $idempotencyKey = null
    ): array {
        $result = $this->idempotencyService->execute(
            user: $actor,
            key: $idempotencyKey,
            scope: "ride_request.respond.{$rideRequest->id}",
            payload: [
                'ride_request_id' => $rideRequest->id,
                'decision' => $decision,
            ],
            resourceClass: RideRequest::class,
            operation: function () use ($actor, $rideRequest, $decision): RideRequest {
                // Lock driver routine FIRST to serialize concurrent acceptances competing for seats
                $driverRoutine = Routine::query()
                    ->whereKey($rideRequest->driver_routine_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedRequest = RideRequest::query()
                    ->with(['driverRoutine', 'passengerRoutine'])
                    ->whereKey($rideRequest->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                return match ($decision) {
                    'accept' => $this->accept($actor, $driverRoutine, $lockedRequest),
                    'reject' => $this->reject($actor, $lockedRequest),
                    'cancel' => $this->cancel($actor, $lockedRequest),
                    default => throw ValidationException::withMessages([
                        'decision' => 'Ação inválida para solicitação de carona.',
                    ]),
                };
            }
        );

        return [
            'ride_request' => $result['model'],
            'replayed' => $result['replayed'],
        ];
    }

    private function accept(User $actor, Routine $driverRoutine, RideRequest $rideRequest): RideRequest
    {
        if (! $rideRequest->isParticipant($actor) || $rideRequest->requested_by_user_id === $actor->id) {
            throw ValidationException::withMessages([
                'ride_request' => 'Apenas o destinatário da solicitação pode aceitá-la.',
            ]);
        }

        if ($rideRequest->status !== MatchRequestStatus::PENDING) {
            throw ValidationException::withMessages([
                'ride_request' => 'Esta solicitação não está mais pendente.',
            ]);
        }

        // Re-check seats while holding the driver routine row lock
        $selectedDays = $rideRequest->selected_days ?? [];
        if ($driverRoutine->availableSeats($selectedDays) < 1) {
            throw ValidationException::withMessages([
                'seats' => 'Não há mais vagas disponíveis nos dias selecionados desta rotina.',
            ]);
        }

        $rideRequest->update([
            'status' => MatchRequestStatus::ACCEPTED,
            'responded_at' => now(),
        ]);

        $this->generateUpcomingTrips($driverRoutine, $rideRequest);

        return $rideRequest->fresh(['driverRoutine', 'passengerRoutine', 'trips']);
    }

    private function reject(User $actor, RideRequest $rideRequest): RideRequest
    {
        if (! $rideRequest->isParticipant($actor) || $rideRequest->requested_by_user_id === $actor->id) {
            throw ValidationException::withMessages([
                'ride_request' => 'Apenas o destinatário da solicitação pode recusá-la.',
            ]);
        }

        if ($rideRequest->status !== MatchRequestStatus::PENDING) {
            throw ValidationException::withMessages([
                'ride_request' => 'Esta solicitação não está mais pendente.',
            ]);
        }

        $rideRequest->update([
            'status' => MatchRequestStatus::REJECTED,
            'responded_at' => now(),
        ]);

        return $rideRequest->fresh(['driverRoutine', 'passengerRoutine']);
    }

    private function cancel(User $actor, RideRequest $rideRequest): RideRequest
    {
        if (! $rideRequest->isParticipant($actor)) {
            throw ValidationException::withMessages([
                'ride_request' => 'Apenas participantes podem cancelar esta solicitação.',
            ]);
        }

        if ($rideRequest->status->isFinal()) {
            throw ValidationException::withMessages([
                'ride_request' => 'Esta solicitação já foi finalizada.',
            ]);
        }

        $rideRequest->update([
            'status' => MatchRequestStatus::CANCELLED,
            'responded_at' => now(),
        ]);

        $upcomingTrips = RideTrip::query()
            ->where('ride_request_id', $rideRequest->id)
            ->whereIn('status', [
                TripStatus::SCHEDULED->value,
                TripStatus::CONFIRMED->value,
                TripStatus::ARRIVED->value,
            ])
            ->whereDate('scheduled_date', '>=', today())
            ->lockForUpdate()
            ->get();

        $now = now();
        foreach ($upcomingTrips as $trip) {
            $refundAmount = round(
                (float) ($trip->total_passenger_brl ?? $rideRequest->total_passenger_brl ?? $rideRequest->estimated_cost_split ?? 0.0),
                2
            );

            $trip->update([
                'status' => TripStatus::CANCELLED,
                'cancelled_by_user_id' => $actor->id,
                'cancelled_at' => $now,
                'refund_amount_brl' => $refundAmount,
                'refund_status' => 'full_refund',
                'pricing_adjusted_at' => $now,
            ]);
        }

        return $rideRequest->fresh(['driverRoutine', 'passengerRoutine']);
    }

    /**
     * Generates recurring RideTrip entries for the configured scheduling horizon.
     */
    private function generateUpcomingTrips(Routine $driverRoutine, RideRequest $rideRequest): void
    {
        $selectedDays = $rideRequest->selected_days ?? [];
        if ($selectedDays === []) {
            return;
        }

        $horizonDays = max(7, (int) config('wego.trips.schedule_horizon_days', 14));
        $start = CarbonImmutable::today();

        for ($offset = 0; $offset < $horizonDays; $offset++) {
            $date = $start->addDays($offset);
            $dayEnum = DayOfWeek::fromIsoDay($date->dayOfWeekIso);

            if (! in_array($dayEnum->value, $selectedDays, true)) {
                continue;
            }

            RideTrip::query()->firstOrCreate(
                [
                    'ride_request_id' => $rideRequest->id,
                    'scheduled_date' => $date->toDateString(),
                ],
                [
                    'departure_time' => $driverRoutine->departure_time,
                    'driver_confirmed' => false,
                    'passenger_confirmed' => false,
                    'status' => TripStatus::SCHEDULED,
                    'boarding_code' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
                    'shared_distance_km' => $rideRequest->shared_distance_km,
                    'driver_route_distance_km' => $rideRequest->driver_route_distance_km,
                    'base_contribution_brl' => $rideRequest->base_contribution_brl,
                    'service_fee_brl' => $rideRequest->service_fee_brl,
                    'total_passenger_brl' => $rideRequest->total_passenger_brl ?? $rideRequest->estimated_cost_split,
                    'pricing_snapshot' => $rideRequest->pricing_snapshot,
                    'refund_amount_brl' => 0.00,
                    'refund_status' => 'none',
                ]
            );
        }
    }
}
