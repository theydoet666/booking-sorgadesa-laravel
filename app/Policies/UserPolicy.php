<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAktif() && $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAktif() && $user->isSuperAdmin();
    }

    public function updateStatus(User $user, User $target): bool
    {
        return $user->isAktif() && $user->isSuperAdmin();
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $user->isAktif() && $user->isSuperAdmin();
    }
}
