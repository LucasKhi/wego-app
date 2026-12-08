<?php

namespace App\Actions;

use App\Enums\TripStatus;
use App\Models\RideTrip;
use App\Models\User;
use App\Services\IdempotencyService;
use Illuminate\Validation\ValidationException;

class UpdateRideTripStatusAction
{
    public function __construct(
        private readonly IdempotencyService $idempotencyService,
    ) {}

    /**
     * Confirms, completes, or cancels a scheduled RideTrip under MySQL row lock and idempotency.
     *
     * @param  'confirm'|'cancel'|'complete'  $action
     * @return array{ride_trip: RideTrip, replayed: bool}
     */
    public function execute(
        User $actor,
        RideTrip $rideTrip,
        string $action,
        ?string $idempotencyKey = null
    ): array {
        $result = $this->idempotencyService->execute(
            user: $actor,
            key: $idempotencyKey,
            scope: "ride_trip.{$action}.{$rideTrip->id}",
            payload: [
                'ride_trip_id' => $rideTrip->id,
                'action' => $action,
            ],
            resourceClass: RideTrip::class,
            operation: function () use ($actor, $rideTrip, $action): RideTrip {
                $lockedTrip = RideTrip::query()
                    ->with(['rideRequest.driverRoutine', 'rideRequest.passengerRoutine'])
                    ->whereKey($rideTrip->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $rideRequest = $lockedTrip->rideRequest;
                if (! $rideRequest || ! $rideRequest->isParticipant($actor)) {
                    throw ValidationException::withMessages([
                        'trip' => 'Você não participa desta viagem.',
                    ]);
                }

                if ($action === 'confirm') {
                    if ($lockedTrip->status->isFinal()) {
                        throw ValidationException::withMessages([
                            'trip' => 'Esta viagem já foi finalizada ou cancelada.',
                        ]);
                    }

                    $driverConfirmed = $lockedTrip->driver_confirmed || $rideRequest->isDriver($actor);
                    $passengerConfirmed = $lockedTrip->passenger_confirmed || $rideRequest->isPassenger($actor);

                    $nextStatus = ($driverConfirmed && $passengerConfirmed)
                        ? TripStatus::CONFIRMED
                        : TripStatus::SCHEDULED;

                    $lockedTrip->update([
                        'driver_confirmed' => $driverConfirmed,
                        'passenger_confirmed' => $passengerConfirmed,
                        'status' => $nextStatus,
                    ]);

                    return $lockedTrip->fresh();
                }

                if ($action === 'cancel') {
                    if (! $lockedTrip->status->isCancellable()) {
                        throw ValidationException::withMessages([
                            'trip' => 'Esta viagem não pode mais ser cancelada.',
                        ]);
                    }

                    $now = now();
                    $refundAmount = round(
                        (float) ($lockedTrip->total_passenger_brl ?? $rideRequest->total_passenger_brl ?? $rideRequest->estimated_cost_split ?? 0.0),
                        2
                    );

                    $lockedTrip->update([
                        'status' => TripStatus::CANCELLED,
                        'cancelled_by_user_id' => $actor->id,
                        'cancelled_at' => $now,
                        'refund_amount_brl' => $refundAmount,
                        'refund_status' => 'full_refund',
                        'pricing_adjusted_at' => $now,
                    ]);

                    return $lockedTrip->fresh();
                }

                if ($action === 'complete') {
                    if ($lockedTrip->status !== TripStatus::CONFIRMED) {
                        throw ValidationException::withMessages([
                            'trip' => 'A viagem precisa estar confirmada por ambos antes de ser concluída.',
                        ]);
                    }

                    $lockedTrip->update([
                        'status' => TripStatus::COMPLETED,
                    ]);

                    // Atomically increment trips_count for driver and passenger
                    $participantIds = array_filter([
                        $rideRequest->driverRoutine?->user_id,
                        $rideRequest->passengerRoutine?->user_id,
                    ]);

                    if ($participantIds !== []) {
                        User::query()
                            ->whereIn('id', $participantIds)
                            ->increment('trips_count');
                    }

                    return $lockedTrip->fresh();
                }

                throw ValidationException::withMessages([
                    'action' => 'Ação inválida para viagem.',
                ]);
            }
        );

        return [
            'ride_trip' => $result['model'],
            'replayed' => $result['replayed'],
        ];
    }
}
