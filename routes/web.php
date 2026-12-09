<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\LapanganController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TestimoniController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\PublicBookingController;
use App\Http\Controllers\Public\PublicReceiptController;
use App\Http\Controllers\Public\PublicScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('sitemap');
Route::get('/api/jadwal', [PublicScheduleController::class, 'index'])
    ->middleware('throttle:public-schedule')
    ->name('api.jadwal');
Route::post('/booking', [PublicBookingController::class, 'store'])
    ->middleware('throttle:public-booking')
    ->name('booking.store');
Route::get('/struk-booking/{booking}', [PublicReceiptController::class, 'booking'])
    ->middleware('signed')
    ->name('booking.struk');
Route::get('/struk-pembayaran/{pembayaran}', [PublicReceiptController::class, 'pembayaran'])
    ->middleware('signed')
    ->name('booking.pembayaran.struk');

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'attempt'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('admin')->middleware(['auth', 'active.staff'])->group(function (): void {
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/bookings', [BookingController::class, 'index'])->name('admin.bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])->name('admin.bookings.store');
    Route::get('/bookings/scan', [BookingController::class, 'scan'])->name('admin.bookings.scan');
    Route::get('/bookings/scan/lookup', [BookingController::class, 'scanLookup'])->name('admin.bookings.scan.lookup');
    Route::put('/bookings/{booking}', [BookingController::class, 'update'])->name('admin.bookings.update');
    Route::patch('/bookings/{booking}/status', [BookingController::class, 'transition'])->name('admin.bookings.status');
    Route::patch('/bookings/{booking}/pembayaran', [BookingController::class, 'updatePayment'])->name('admin.bookings.payment');
    Route::post('/bookings/{booking}/pembayaran/catat', [BookingController::class, 'recordPayment'])->name('admin.bookings.payment.record');
    Route::get('/bookings/{booking}/struk', [BookingController::class, 'struk'])->name('admin.bookings.struk');
    Route::get('/bookings/pembayaran/{pembayaran}/struk', [BookingController::class, 'paymentReceipt'])->name('admin.bookings.pembayaran.struk');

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
    Route::get('/pos/struk/{transaksi}', [PosController::class, 'struk'])->name('admin.pos.struk');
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

    Route::middleware('can:manage-settings')->prefix('settings')->group(function (): void {
        Route::get('/', [SettingController::class, 'index'])->name('admin.settings.index');
        Route::put('/umum', [SettingController::class, 'updateUmum'])->name('admin.settings.umum');
        Route::post('/logo', [SettingController::class, 'uploadLogo'])->name('admin.settings.logo');
        Route::post('/qris', [SettingController::class, 'uploadQris'])->name('admin.settings.qris');
        Route::put('/konten', [SettingController::class, 'updateKonten'])->name('admin.settings.konten');
        Route::post('/hero', [SettingController::class, 'uploadHero'])->name('admin.settings.hero');

        Route::post('/lapangan', [LapanganController::class, 'store'])->name('admin.settings.lapangan.store');
        Route::put('/lapangan/{lapangan}', [LapanganController::class, 'update'])->name('admin.settings.lapangan.update');
        Route::delete('/lapangan/{lapangan}', [LapanganController::class, 'destroy'])->name('admin.settings.lapangan.destroy');
        Route::patch('/lapangan/{lapangan}/maintenance', [LapanganController::class, 'maintenance'])->name('admin.settings.lapangan.maintenance');
        Route::patch('/lapangan/{lapangan}/aktifkan', [LapanganController::class, 'aktifkan'])->name('admin.settings.lapangan.aktifkan');

        Route::post('/galeri', [GaleriController::class, 'store'])->name('admin.settings.galeri.store');
        Route::put('/galeri/{galeri}', [GaleriController::class, 'update'])->name('admin.settings.galeri.update');
        Route::delete('/galeri/{galeri}', [GaleriController::class, 'destroy'])->name('admin.settings.galeri.destroy');

        Route::post('/testimoni', [TestimoniController::class, 'store'])->name('admin.settings.testimoni.store');
        Route::put('/testimoni/{testimoni}', [TestimoniController::class, 'update'])->name('admin.settings.testimoni.update');
        Route::delete('/testimoni/{testimoni}', [TestimoniController::class, 'destroy'])->name('admin.settings.testimoni.destroy');

        Route::middleware('can:manage-staff')->group(function (): void {
            Route::post('/staf', [StaffController::class, 'store'])->name('admin.settings.staf.store');
            Route::patch('/staf/{user}/status', [StaffController::class, 'toggleStatus'])->name('admin.settings.staf.status');
            Route::patch('/staf/{user}/must-change', [StaffController::class, 'toggleMustChange'])->name('admin.settings.staf.must-change');
            Route::post('/staf/{user}/reset-password', [StaffController::class, 'resetPassword'])->name('admin.settings.staf.reset-password');
        });

        Route::get('/log', [ActivityLogController::class, 'index'])
            ->middleware('can:view-logs')
            ->name('admin.settings.log');
    });
});
