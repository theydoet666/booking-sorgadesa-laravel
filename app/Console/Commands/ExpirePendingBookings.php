<?php

namespace App\Console\Commands;

use App\Enums\LogKategori;
use App\Enums\StatusBooking;
use App\Enums\StatusPembayaran;
use App\Enums\SumberBooking;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Services\ActivityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingBookings extends Command
{
    protected $signature = 'bookings:expire-pending';

    protected $description = 'Membatalkan otomatis booking Pending Belum Bayar dari Landing Page yang melewati batas waktu (BR-26).';

    public function handle(): int
    {
        $hours = (int) config('sorga.booking_pending_expire_hours', 2);
        $cutoff = now('Asia/Makassar')->subHours($hours);
        $today = now('Asia/Makassar')->toDateString();

        $expiredCount = DB::transaction(function () use ($cutoff, $today): int {
            $ids = Booking::query()
                ->where('status_booking', StatusBooking::Pending->value)
                ->where('status_pembayaran', StatusPembayaran::BelumBayar->value)
                ->where('sumber_booking', SumberBooking::LandingPage->value)
                ->where(function ($query) use ($cutoff, $today): void {
                    $query->where('created_at', '<', $cutoff)
                        ->orWhereDate('tanggal', '<', $today);
                })
                ->lockForUpdate()
                ->pluck('id');

            if ($ids->isEmpty()) {
                return 0;
            }

            DB::table('booking')
                ->whereIn('id', $ids->all())
                ->update([
                    'status_booking' => StatusBooking::Dibatalkan->value,
                    'catatan' => DB::raw("TRIM(CONCAT(COALESCE(catatan, ''), ' [Otomatis Dibatalkan: Batas Waktu Pembayaran Habis]'))"),
                    'updated_at' => now('Asia/Makassar'),
                ]);

            BookingSlot::query()->whereIn('booking_id', $ids->all())->delete();

            return $ids->count();
        }, 3);

        if ($expiredCount > 0) {
            ActivityLogger::log(
                'Pembersihan Booking Expired',
                "{$expiredCount} booking Pending kedaluwarsa dibatalkan otomatis.",
                LogKategori::System,
                null,
                'Sistem Auto-Cancel'
            );
        }

        $this->info("Selesai. {$expiredCount} booking dibatalkan.");

        return self::SUCCESS;
    }
}
