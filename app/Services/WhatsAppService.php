<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    public function __construct(
        private readonly SettingService $settings,
    ) {}

    /**
     * Kirim notifikasi WhatsApp ke admin saat ada booking publik baru via Fonnte.
     * Tidak pernah melempar exception agar transaksi booking tetap berhasil.
     */
    public function sendNewBookingNotification(Booking $booking, string $lapanganName): bool
    {
        if (! (bool) config('services.fonnte.enabled', false)) {
            return false;
        }

        $token = trim((string) config('services.fonnte.token', ''));
        if ($token === '') {
            return false;
        }

        $target = trim((string) config('services.fonnte.target', ''));
        if ($target === '') {
            $target = trim($this->settings->get('nomor_wa_admin', ''));
        }

        if ($target === '') {
            Log::warning('Notifikasi WA Fonnte dilewati: nomor tujuan admin kosong.', [
                'kode_booking' => $booking->kode_booking,
            ]);

            return false;
        }

        $endpoint = trim((string) config('services.fonnte.endpoint', 'https://api.fonnte.com/send'));
        $timeout = max(1, (int) config('services.fonnte.timeout', 5));

        try {
            $response = Http::timeout($timeout)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post($endpoint, [
                    'target' => $target,
                    'message' => $this->formatNewBookingMessage($booking, $lapanganName),
                    'countryCode' => '62',
                ]);

            $body = $response->json();
            $statusOk = is_array($body) ? ($body['status'] ?? true) !== false : true;

            if (! $response->successful() || ! $statusOk) {
                Log::warning('Gagal mengirim notifikasi WA Fonnte.', [
                    'kode_booking' => $booking->kode_booking,
                    'http_status' => $response->status(),
                    'response' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Exception saat mengirim notifikasi WA Fonnte.', [
                'kode_booking' => $booking->kode_booking,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function formatNewBookingMessage(Booking $booking, string $lapanganName): string
    {
        $total = number_format((float) $booking->total_harga, 0, ',', '.');
        $tanggal = $booking->tanggal->format('d/m/Y');
        $jamMulai = substr($booking->jam_mulai, 0, 5);
        $jamSelesai = substr($booking->jam_selesai, 0, 5);

        $lines = [
            '*BOOKING BARU MASUK*',
            "Kode: {$booking->kode_booking}",
            "Lapangan: {$lapanganName}",
            "Tanggal: {$tanggal}",
            "Jam: {$jamMulai} - {$jamSelesai} WITA",
            "Pemesan: {$booking->nama_pemesan} ({$booking->no_hp})",
            "Total: Rp {$total}",
            "Status: {$booking->status_booking->value}",
        ];

        $catatan = trim((string) ($booking->catatan ?? ''));
        if ($catatan !== '') {
            $lines[] = "Catatan: {$catatan}";
        }

        $lines[] = '';
        $lines[] = 'Kelola: '.url('/admin/bookings');

        return implode("\n", $lines);
    }
}
