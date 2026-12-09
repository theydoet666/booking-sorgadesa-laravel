<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPembayaran;
use App\Services\SettingService;
use Illuminate\View\View;

/**
 * Halaman struk publik yang hanya bisa diakses lewat signed URL
 * (dikirim ke pelanggan saat booking / pembayaran dicatat).
 */
class PublicReceiptController extends Controller
{
    public function booking(Booking $booking, SettingService $settingService): View
    {
        $booking->load(['lapangan', 'pembayaran.user']);

        return view('receipts.booking', [
            'booking' => $booking,
            'settings' => $settingService->all(),
        ]);
    }

    public function pembayaran(BookingPembayaran $pembayaran, SettingService $settingService): View
    {
        $pembayaran->load(['booking.lapangan', 'booking.pembayaran', 'user']);

        $urutan = $pembayaran->booking->pembayaran
            ->search(fn (BookingPembayaran $item): bool => $item->id === $pembayaran->id);

        return view('receipts.kuitansi', [
            'pembayaran' => $pembayaran,
            'booking' => $pembayaran->booking,
            'urutan' => $urutan === false ? 1 : $urutan + 1,
            'settings' => $settingService->all(),
        ]);
    }
}
