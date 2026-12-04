<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusBooking;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Produk;
use App\Models\TransaksiPos;
use App\Services\SettingService;
use App\Support\TimeSlots;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(SettingService $settingService): View
    {
        $now = now('Asia/Makassar');
        $today = $now->toDateString();
        $startOfDay = $now->copy()->startOfDay()->format('Y-m-d H:i:s');
        $endOfDay = $now->copy()->addDay()->startOfDay()->format('Y-m-d H:i:s');

        $bookingStats = DB::table('booking')
            ->where('tanggal', $today)
            ->where('status_booking', '!=', StatusBooking::Dibatalkan->value)
            ->selectRaw('COUNT(*) as total_booking, COALESCE(SUM(total_harga), 0) as omset_sewa, COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(jam_selesai, jam_mulai))) / 3600, 0) as total_jam')
            ->first();

        $totalBookingHariIni = (int) ($bookingStats->total_booking ?? 0);
        $omsetSewa = (float) ($bookingStats->omset_sewa ?? 0);
        $totalJam = (float) ($bookingStats->total_jam ?? 0);

        $omsetPos = (float) TransaksiPos::query()
            ->where('tanggal', '>=', $startOfDay)
            ->where('tanggal', '<', $endOfDay)
            ->sum('total_belanja');

        $omsetHariIni = $omsetSewa + $omsetPos;

        $jamBuka = substr($settingService->get('jam_buka', '08:00'), 0, 5);
        $jamTutup = substr($settingService->get('jam_tutup', '22:00'), 0, 5);
        $jamOperasionalPerHari = max(1.0, TimeSlots::durationHours($jamBuka, $jamTutup));
        $lapanganAktifCount = Lapangan::query()->aktif()->count();
        $kapasitas = $lapanganAktifCount * $jamOperasionalPerHari;

        $okupansiHariIni = $kapasitas > 0
            ? (int) min(100, round(($totalJam / $kapasitas) * 100))
            : 0;

        $stokMenipisCount = Produk::query()->stokMenipis()->count();

        $bookingHariIni = Booking::query()
            ->with('lapangan')
            ->tanggal($today)
            ->orderBy('jam_mulai')
            ->paginate(5)
            ->withQueryString();

        return view('admin.dashboard', [
            'today' => $today,
            'totalBookingHariIni' => $totalBookingHariIni,
            'omsetHariIni' => $omsetHariIni,
            'okupansiHariIni' => $okupansiHariIni,
            'stokMenipisCount' => $stokMenipisCount,
            'bookingHariIni' => $bookingHariIni,
        ]);
    }
}
