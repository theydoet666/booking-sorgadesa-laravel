<?php

use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\PublicBookingController;
use App\Http\Controllers\Public\PublicScheduleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('sitemap');
Route::get('/api/jadwal', [PublicScheduleController::class, 'index'])
    ->middleware('throttle:public-schedule')
    ->name('api.jadwal');
Route::post('/booking', [PublicBookingController::class, 'store'])
    ->middleware('throttle:public-booking')
    ->name('booking.store');

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'attempt'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('admin')->middleware(['auth', 'active.staff'])->group(function (): void {
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/bookings', [BookingController::class, 'index'])->name('admin.bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])->name('admin.bookings.store');
    Route::put('/bookings/{booking}', [BookingController::class, 'update'])->name('admin.bookings.update');
    Route::patch('/bookings/{booking}/status', [BookingController::class, 'transition'])->name('admin.bookings.status');
    Route::patch('/bookings/{booking}/pembayaran', [BookingController::class, 'updatePayment'])->name('admin.bookings.payment');

    Route::get('/schedules', [ScheduleController::class, 'index'])->name('admin.schedules.index');
    Route::middleware('can:manage-schedules')->group(function (): void {
        Route::post('/schedules', [ScheduleController::class, 'store'])->name('admin.schedules.store');
        Route::put('/schedules/{jadwal}', [ScheduleController::class, 'update'])->name('admin.schedules.update');
        Route::patch('/schedules/{jadwal}/toggle', [ScheduleController::class, 'toggle'])->name('admin.schedules.toggle');
        Route::delete('/schedules/{jadwal}', [ScheduleController::class, 'destroy'])->name('admin.schedules.destroy');
        Route::post('/schedules/generate', [ScheduleController::class, 'generate'])->name('admin.schedules.generate');
    });

    Route::get('/pos', [PosController::class, 'index'])->name('admin.pos.index');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('admin.pos.checkout');
    Route::middleware('can:manage-products')->group(function (): void {
        Route::post('/pos/produk', [ProdukController::class, 'store'])->name('admin.pos.produk.store');
        Route::put('/pos/produk/{produk}', [ProdukController::class, 'update'])->name('admin.pos.produk.update');
        Route::delete('/pos/produk/{produk}', [ProdukController::class, 'destroy'])->name('admin.pos.produk.destroy');
    });

    Route::middleware('can:view-reports')->group(function (): void {
        Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('admin.reports.pdf');
        Route::get('/reports/csv', [ReportController::class, 'csv'])->name('admin.reports.csv');
    });

    Route::get('/settings', function (Request $request) {
        $tab = (string) $request->query('tab', 'umum');
        if ($tab === 'staf') {
            Gate::authorize('manage-staff');
        } elseif ($tab === 'log') {
            Gate::authorize('view-logs');
        }

        return view('admin.placeholder', [
            'title' => 'Pengaturan Sistem',
            'description' => 'Pengaturan umum, lapangan, staf, galeri, testimoni, konten, dan log aktivitas.',
        ]);
    })->middleware('can:manage-settings')->name('admin.settings.index');
});
