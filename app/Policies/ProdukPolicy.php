<?php

namespace App\Policies;

use App\Models\Produk;
use App\Models\User;

class ProdukPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAktif() && $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAktif() && $user->isAdmin();
    }

    public function update(User $user, Produk $produk): bool
    {
        return $user->isAktif() && $user->isAdmin();
    }

    public function delete(User $user, Produk $produk): bool
    {
        return $user->isAktif() && $user->isAdmin();
    }
}
