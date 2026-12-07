<?php

namespace App\Policies;

use App\Enums\MatchRequestStatus;
use App\Models\RideRequest;
use App\Models\User;

class RideRequestPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, RideRequest $rideRequest): bool
    {
        $rideRequest->loadMissing(['driverRoutine', 'passengerRoutine']);

        return $rideRequest->isParticipant($user);
    }

    /**
     * Only the recipient (counterpart who did not initiate the request) can accept or reject.
     */
    public function respond(User $user, RideRequest $rideRequest): bool
    {
        $rideRequest->loadMissing(['driverRoutine', 'passengerRoutine']);

        return $rideRequest->isParticipant($user)
            && $rideRequest->requested_by_user_id !== $user->id
            && $rideRequest->status === MatchRequestStatus::PENDING;
    }

    public function cancel(User $user, RideRequest $rideRequest): bool
    {
        $rideRequest->loadMissing(['driverRoutine', 'passengerRoutine']);

        return $rideRequest->isParticipant($user)
            && ! $rideRequest->status->isFinal();
    }
}
