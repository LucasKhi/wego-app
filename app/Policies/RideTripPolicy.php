<?php

namespace App\Policies;

use App\Enums\TripStatus;
use App\Models\RideTrip;
use App\Models\User;

class RideTripPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, RideTrip $rideTrip): bool
    {
        $rideTrip->loadMissing(['rideRequest.driverRoutine', 'rideRequest.passengerRoutine']);

        return $rideTrip->rideRequest?->isParticipant($user) ?? false;
    }

    public function confirm(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip) && ! $rideTrip->status->isFinal();
    }

    public function cancel(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip) && $rideTrip->status->isCancellable();
    }

    public function complete(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip) && $rideTrip->status === TripStatus::CONFIRMED;
    }

    public function review(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip)
            && in_array($rideTrip->status, [TripStatus::CONFIRMED, TripStatus::COMPLETED], true);
    }

    public function report(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip);
    }
}
