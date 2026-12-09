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

    public function arrive(User $user, RideTrip $rideTrip): bool
    {
        $rideTrip->loadMissing(['rideRequest.driverRoutine']);

        return ($rideTrip->rideRequest?->isDriver($user) ?? false)
            && in_array($rideTrip->status, [TripStatus::SCHEDULED, TripStatus::CONFIRMED], true);
    }

    public function board(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip)
            && in_array($rideTrip->status, [TripStatus::SCHEDULED, TripStatus::CONFIRMED, TripStatus::ARRIVED], true);
    }

    public function cancel(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip) && $rideTrip->status->isCancellable();
    }

    public function complete(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip)
            && in_array(
                $rideTrip->status,
                [TripStatus::SCHEDULED, TripStatus::CONFIRMED, TripStatus::ARRIVED, TripStatus::IN_PROGRESS],
                true
            );
    }

    public function review(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip)
            && $rideTrip->status === TripStatus::COMPLETED;
    }

    public function report(User $user, RideTrip $rideTrip): bool
    {
        return $this->view($user, $rideTrip);
    }
}
