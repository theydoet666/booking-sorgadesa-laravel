<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicScheduleController extends Controller
{
    public function index(Request $request, SettingService $settingService): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ]);

        $tanggal = $validated['tanggal'] ?? now('Asia/Makassar')->toDateString();

        $lapangan = Lapangan::query()
            ->publik()
            ->orderBy('kode_lapangan')
            ->get();

        $tutup = [];
        $lapanganPayload = [];

        foreach ($lapangan as $lap) {
            if ($lap->isClosedOn($tanggal)) {
                $tutup[] = $lap->id;
            }

            $lapanganPayload[] = [
                'id' => $lap->id,
                'kode' => $lap->kode_lapangan,
                'nama' => $lap->nama_lapangan,
                'status' => $lap->status->value,
                'harga_per_jam' => (int) round((float) $lap->harga_per_jam),
            ];
        }

        $bookings = Booking::query()
            ->aktif()
            ->tanggal($tanggal)
            ->orderBy('jam_mulai')
            ->get(['lapangan_id', 'jam_mulai', 'jam_selesai', 'status_booking'])
            ->map(static fn (Booking $b): array => [
                'lapangan_id' => $b->lapangan_id,
                'jam_mulai' => substr($b->jam_mulai, 0, 5),
                'jam_selesai' => substr($b->jam_selesai, 0, 5),
                'status_booking' => $b->status_booking->value,
            ])
            ->values();

        return response()->json([
            'tanggal' => $tanggal,
            'jam_buka' => substr($settingService->get('jam_buka', '08:00'), 0, 5),
            'jam_tutup' => substr($settingService->get('jam_tutup', '22:00'), 0, 5),
            'lapangan' => $lapanganPayload,
            'tutup' => $tutup,
            'booking' => $bookings,
        ]);
    }
}
