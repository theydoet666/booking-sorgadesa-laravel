<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAktif();
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->isAktif();
    }

    public function create(User $user): bool
    {
        return $user->isAktif();
    }

    public function update(User $user, Booking $booking): bool
    {
        return $user->isAktif();
    }

    public function transition(User $user, Booking $booking): bool
    {
        return $user->isAktif();
    }

    public function updatePayment(User $user, Booking $booking): bool
    {
        return $user->isAktif();
    }

    public function delete(User $user, Booking $booking): bool
    {
        return false;
    }
}
