<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        Gate::define('manage-bookings', fn (User $user): bool => $user->isAktif());
        Gate::define('view-reports', fn (User $user): bool => $user->isAktif() && $user->isAdmin());
        Gate::define('manage-schedules', fn (User $user): bool => $user->isAktif() && $user->isAdmin());
        Gate::define('manage-products', fn (User $user): bool => $user->isAktif() && $user->isAdmin());
        Gate::define('manage-settings', fn (User $user): bool => $user->isAktif() && $user->isAdmin());
        Gate::define('manage-staff', fn (User $user): bool => $user->isAktif() && $user->isSuperAdmin());
        Gate::define('view-logs', fn (User $user): bool => $user->isAktif() && $user->isSuperAdmin());
    }
}
