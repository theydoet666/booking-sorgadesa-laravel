<?php

namespace App\Support;

use App\Models\Booking;
use App\Services\SettingService;

final class WaLink
{
    /**
     * Normalisasi nomor WhatsApp admin: digit saja, harus diawali 62 (BR-31).
     */
    public static function normalizeAdminNumber(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62') && $digits !== '') {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    /**
     * Buat URL wa.me sesuai format BR-30.
     */
    public static function build(Booking $booking, string $namaLapangan, ?string $adminWa = null): string
    {
        $rawWa = $adminWa ?? app(SettingService::class)->get('nomor_wa_admin', '6281234567890');
        $waNumber = self::normalizeAdminNumber($rawWa);

        $tanggal = $booking->tanggal->format('Y-m-d');
        $jamMulai = substr($booking->jam_mulai, 0, 5);
        $jamSelesai = substr($booking->jam_selesai, 0, 5);
        $totalFormatted = Rupiah::format($booking->total_harga);

        $pesan = implode("\n", [
            'Halo Admin Sorga Desa Belega, saya ingin mengonfirmasi pemesanan lapangan sorga desa belega',
            '',
            '*Detail Pemesanan:*',
            "- ID Booking: {$booking->kode_booking}",
            "- Nama: {$booking->nama_pemesan}",
            "- Lapangan: {$namaLapangan}",
            "- Tanggal: {$tanggal}",
            "- Jam: {$jamMulai} - {$jamSelesai}",
            "- Total Biaya: Rp {$totalFormatted}",
            '',
            'Berikut saya lampirkan bukti transfer pembayarannya.',
        ]);

        return "https://wa.me/{$waNumber}?text=".urlencode($pesan);
    }
}
