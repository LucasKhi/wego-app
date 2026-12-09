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
     * Confirms, marks arrival, boards, completes, or cancels a scheduled RideTrip
     * under MySQL row lock and idempotency.
     *
     * @param  'confirm'|'arrive'|'board'|'cancel'|'complete'  $action
     * @return array{ride_trip: RideTrip, replayed: bool}
     */
    public function execute(
        User $actor,
        RideTrip $rideTrip,
        string $action,
        ?string $idempotencyKey = null,
        ?string $boardingCode = null
    ): array {
        $result = $this->idempotencyService->execute(
            user: $actor,
            key: $idempotencyKey,
            scope: "ride_trip.{$action}.{$rideTrip->id}",
            payload: [
                'ride_trip_id' => $rideTrip->id,
                'action' => $action,
                'boarding_code' => $boardingCode !== null ? trim($boardingCode) : null,
            ],
            resourceClass: RideTrip::class,
            operation: function () use ($actor, $rideTrip, $action, $boardingCode): RideTrip {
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

                    $nextStatus = in_array($lockedTrip->status, [TripStatus::ARRIVED, TripStatus::IN_PROGRESS], true)
                        ? $lockedTrip->status
                        : (($driverConfirmed && $passengerConfirmed) ? TripStatus::CONFIRMED : TripStatus::SCHEDULED);

                    $lockedTrip->update([
                        'driver_confirmed' => $driverConfirmed,
                        'passenger_confirmed' => $passengerConfirmed,
                        'status' => $nextStatus,
                    ]);

                    return $lockedTrip->fresh();
                }

                if ($action === 'arrive') {
                    if (! $rideRequest->isDriver($actor)) {
                        throw ValidationException::withMessages([
                            'trip' => 'Apenas o motorista pode informar a chegada ao ponto de encontro.',
                        ]);
                    }

                    if ($lockedTrip->status->isFinal()) {
                        throw ValidationException::withMessages([
                            'trip' => 'Esta viagem já foi finalizada ou cancelada.',
                        ]);
                    }

                    if ($lockedTrip->status === TripStatus::IN_PROGRESS) {
                        throw ValidationException::withMessages([
                            'trip' => 'Esta viagem já está em andamento.',
                        ]);
                    }

                    $code = $lockedTrip->boarding_code ?: str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

                    $lockedTrip->update([
                        'status' => TripStatus::ARRIVED,
                        'arrived_at' => $lockedTrip->arrived_at ?? now(),
                        'driver_confirmed' => true,
                        'boarding_code' => $code,
                    ]);

                    return $lockedTrip->fresh();
                }

                if ($action === 'board') {
                    if ($lockedTrip->status->isFinal()) {
                        throw ValidationException::withMessages([
                            'trip' => 'Esta viagem já foi finalizada ou cancelada.',
                        ]);
                    }

                    if ($lockedTrip->status === TripStatus::IN_PROGRESS) {
                        return $lockedTrip->fresh();
                    }

                    $expectedCode = $lockedTrip->boarding_code;
                    $normalizedInput = $boardingCode !== null ? trim($boardingCode) : null;

                    if ($rideRequest->isDriver($actor)) {
                        if (
                            $normalizedInput === null
                            || $normalizedInput === ''
                            || $expectedCode === null
                            || $normalizedInput !== $expectedCode
                        ) {
                            throw ValidationException::withMessages([
                                'boarding_code' => 'Código de embarque incorreto. Verifique os 4 dígitos com o passageiro.',
                            ]);
                        }
                    } elseif (
                        $normalizedInput !== null
                        && $normalizedInput !== ''
                        && $expectedCode !== null
                        && $normalizedInput !== $expectedCode
                    ) {
                        throw ValidationException::withMessages([
                            'boarding_code' => 'Código de embarque incorreto. Verifique os 4 dígitos com o motorista.',
                        ]);
                    }

                    $lockedTrip->update([
                        'status' => TripStatus::IN_PROGRESS,
                        'boarded_at' => $lockedTrip->boarded_at ?? now(),
                        'driver_confirmed' => true,
                        'passenger_confirmed' => true,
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
                    if (! in_array(
                        $lockedTrip->status,
                        [TripStatus::SCHEDULED, TripStatus::CONFIRMED, TripStatus::ARRIVED, TripStatus::IN_PROGRESS],
                        true
                    )) {
                        throw ValidationException::withMessages([
                            'trip' => 'Esta viagem não pode ser concluída no status atual.',
                        ]);
                    }

                    $lockedTrip->update([
                        'status' => TripStatus::COMPLETED,
                        'completed_at' => now(),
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
