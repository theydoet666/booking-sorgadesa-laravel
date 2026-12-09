<?php

namespace App\Http\Controllers\Public;

use App\Enums\SumberBooking;
use App\Exceptions\CourtClosedException;
use App\Exceptions\SlotConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicBookingRequest;
use App\Models\Lapangan;
use App\Services\BookingService;
use App\Services\DTO\NewBooking;
use App\Services\WhatsAppService;
use App\Support\WaLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\URL;

class PublicBookingController extends Controller
{
    public function store(
        PublicBookingRequest $request,
        BookingService $bookingService,
        WhatsAppService $whatsAppService,
    ): JsonResponse {
        $cooldownSeconds = (int) config('sorga.public_booking_cooldown_seconds', 15);
        $lastAt = (int) $request->session()->get('last_public_booking_at', 0);
        $elapsed = now()->timestamp - $lastAt;

        if ($lastAt > 0 && $elapsed < $cooldownSeconds) {
            $wait = $cooldownSeconds - $elapsed;

            return response()->json([
                'message' => "Sistem mendeteksi pengajuan beruntun. Harap tunggu {$wait} detik sebelum memesan lagi.",
            ], 429)->header('Retry-After', (string) $wait);
        }

        $data = $request->validated();

        try {
            $booking = $bookingService->create(new NewBooking(
                lapanganId: (int) $data['lapangan_id'],
                tanggal: (string) $data['tanggal'],
                jamMulai: (string) $data['jam_mulai'],
                jamSelesai: (string) $data['jam_selesai'],
                nama: (string) $data['nama_pemesan'],
                noHp: (string) $data['no_hp'],
                source: SumberBooking::LandingPage,
                catatan: $data['catatan'] ?? null,
            ));
        } catch (SlotConflictException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        } catch (CourtClosedException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'lapangan_id' => [$e->getMessage()],
                ],
            ], 422);
        }

        $request->session()->put('last_public_booking_at', now()->timestamp);

        $lapangan = Lapangan::query()->findOrFail($booking->lapangan_id);

        $whatsAppService->sendNewBookingNotification($booking, $lapangan->nama_lapangan);

        return response()->json([
            'kode_booking' => $booking->kode_booking,
            'lapangan' => $lapangan->nama_lapangan,
            'tanggal' => $booking->tanggal->format('Y-m-d'),
            'jam_mulai' => substr($booking->jam_mulai, 0, 5),
            'jam_selesai' => substr($booking->jam_selesai, 0, 5),
            'total_harga' => (int) round((float) $booking->total_harga),
            'status_booking' => $booking->status_booking->value,
            'wa_link' => WaLink::build($booking, $lapangan->nama_lapangan),
            'struk_url' => URL::temporarySignedRoute('booking.struk', now()->addDays(7), ['booking' => $booking->id]),
        ], 201);
    }
}
