<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Produk;
use App\Models\User;
use App\Policies\BookingPolicy;
use App\Policies\ProdukPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(Produk::class, ProdukPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Gate::define('manage-bookings', fn (User $user): bool => $user->isAktif());
        Gate::define('view-reports', fn (User $user): bool => $user->isAktif() && $user->isAdmin());
        Gate::define('manage-schedules', fn (User $user): bool => $user->isAktif() && $user->isAdmin());
        Gate::define('manage-products', fn (User $user): bool => $user->isAktif() && $user->isAdmin());
        Gate::define('manage-settings', fn (User $user): bool => $user->isAktif() && $user->isAdmin());
        Gate::define('manage-staff', fn (User $user): bool => $user->isAktif() && $user->isSuperAdmin());
        Gate::define('view-logs', fn (User $user): bool => $user->isAktif() && $user->isSuperAdmin());

        RateLimiter::for('public-schedule', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip() ?? 'unknown');
        });

        RateLimiter::for('public-booking', function (Request $request): Limit {
            $limit = max(1, (int) config('sorga.public_booking_throttle', 5));

            return Limit::perMinute($limit)->by($request->ip() ?? 'unknown');
        });
    }
}
