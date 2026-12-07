<?php

namespace App\Policies;

use App\Models\Routine;
use App\Models\User;

class RoutinePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Routine $routine): bool
    {
        return $routine->is_active || $routine->user_id === $user->id;
    }

    /**
     * Qualquer usuário autenticado (USER ou ADMIN) pode criar rotinas
     * tanto como motorista quanto como passageiro na mesma conta.
     */
    public function create(User $user): bool
    {
        return $user->role?->canDrive() || $user->role?->canRide() || true;
    }

    public function update(User $user, Routine $routine): bool
    {
        return $routine->user_id === $user->id;
    }

    public function delete(User $user, Routine $routine): bool
    {
        return $routine->user_id === $user->id;
    }

    public function viewMatches(User $user, Routine $routine): bool
    {
        return $routine->user_id === $user->id;
    }
}
