<?php

namespace App\Services;

use App\Enums\KategoriProduk;
use App\Enums\StatusBooking;
use App\Enums\StatusLapangan;
use App\Models\Booking;
use App\Models\TransaksiPos;
use App\Services\DTO\ReportSummary;
use App\Support\TimeSlots;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {}

    public function summary(Carbon $mulai, Carbon $akhir): ReportSummary
    {
        $start = $mulai->copy()->timezone('Asia/Makassar')->startOfDay();
        $end = $akhir->copy()->timezone('Asia/Makassar')->startOfDay();

        $mulaiStr = $start->toDateString();
        $akhirStr = $end->toDateString();
        $posStartStr = $start->format('Y-m-d H:i:s');
        $posEndStr = $end->copy()->addDay()->format('Y-m-d H:i:s');

        $jamBuka = substr($this->settingService->get('jam_buka', '08:00'), 0, 5);
        $jamTutup = substr($this->settingService->get('jam_tutup', '22:00'), 0, 5);
        $jamOperasional = max(1.0, TimeSlots::durationHours($jamBuka, $jamTutup));

        $totalHari = (int) $start->diffInDays($end) + 1;
        $kapasitasPerLapangan = $totalHari * $jamOperasional;

        $lapanganRows = DB::table('lapangan as l')
            ->leftJoin('booking as b', function ($join) use ($mulaiStr, $akhirStr): void {
                $join->on('b.lapangan_id', '=', 'l.id')
                    ->where('b.status_booking', '!=', StatusBooking::Dibatalkan->value)
                    ->whereBetween('b.tanggal', [$mulaiStr, $akhirStr]);
            })
            ->groupBy('l.id', 'l.kode_lapangan', 'l.nama_lapangan', 'l.status')
            ->orderBy('l.kode_lapangan')
            ->selectRaw('
                l.id,
                l.kode_lapangan,
                l.nama_lapangan,
                l.status,
                COUNT(b.id) AS total_booking,
                COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai))) / 3600, 0) AS total_jam,
                COALESCE(SUM(b.total_harga), 0) AS omset,
                COALESCE(SUM(b.nominal_dibayar), 0) AS terbayar
            ')
            ->get();

        $kinerjaLapangan = [];
        $omsetSewa = 0.0;
        $totalJamTerpakai = 0.0;
        $totalTerbayar = 0.0;
        $aktifCount = 0;

        foreach ($lapanganRows as $row) {
            $jam = round((float) $row->total_jam, 2);
            $omset = round((float) $row->omset, 2);
            $terbayar = round((float) $row->terbayar, 2);
            $okupansi = $kapasitasPerLapangan > 0
                ? (int) min(100, round(($jam / $kapasitasPerLapangan) * 100))
                : 0;

            if ($row->status === StatusLapangan::Aktif->value) {
                $aktifCount++;
            }

            $omsetSewa += $omset;
            $totalJamTerpakai += $jam;
            $totalTerbayar += $terbayar;

            $kinerjaLapangan[] = [
                'id' => (int) $row->id,
                'kode_lapangan' => (string) $row->kode_lapangan,
                'nama_lapangan' => (string) $row->nama_lapangan,
                'status' => (string) $row->status,
                'total_booking' => (int) $row->total_booking,
                'total_jam' => $jam,
                'omset' => $omset,
                'okupansi' => $okupansi,
            ];
        }

        $kapasitasTotal = $aktifCount * $kapasitasPerLapangan;
        $okupansiKeseluruhan = $kapasitasTotal > 0
            ? (int) min(100, round(($totalJamTerpakai / $kapasitasTotal) * 100))
            : 0;

        $posRows = DB::table('transaksi_pos_item as i')
            ->join('transaksi_pos as t', 't.id', '=', 'i.transaksi_pos_id')
            ->join('produk as p', 'p.id', '=', 'i.produk_id')
            ->where('t.tanggal', '>=', $posStartStr)
            ->where('t.tanggal', '<', $posEndStr)
            ->groupBy('p.kategori')
            ->selectRaw('
                p.kategori,
                COALESCE(SUM(i.qty), 0) AS qty,
                COALESCE(SUM(i.harga_satuan * i.qty), 0) AS omset,
                COALESCE(SUM((i.harga_satuan - COALESCE(i.harga_modal_satuan, NULLIF(p.harga_modal, 0), i.harga_satuan * 0.7)) * i.qty), 0) AS laba
            ')
            ->get()
            ->keyBy('kategori');

        $rekapKategoriPos = [];
        $labaKotorPos = 0.0;

        foreach (KategoriProduk::cases() as $kat) {
            $match = $posRows->get($kat->value);
            $qty = $match !== null ? (int) $match->qty : 0;
            $omsetKat = $match !== null ? round((float) $match->omset, 2) : 0.0;
            $labaKat = $match !== null ? round((float) $match->laba, 2) : 0.0;

            $labaKotorPos += $labaKat;

            $rekapKategoriPos[] = [
                'kategori' => $kat->value,
                'qty' => $qty,
                'omset' => $omsetKat,
                'laba' => $labaKat,
            ];
        }

        $omsetPos = round((float) TransaksiPos::query()
            ->where('tanggal', '>=', $posStartStr)
            ->where('tanggal', '<', $posEndStr)
            ->sum('total_belanja'), 2);

        $totalOmset = round($omsetSewa + $omsetPos, 2);
        $totalPiutang = max(0.0, round($omsetSewa - $totalTerbayar, 2));

        return new ReportSummary(
            mulai: $mulaiStr,
            akhir: $akhirStr,
            totalHari: $totalHari,
            jamOperasionalPerHari: $jamOperasional,
            omsetSewa: round($omsetSewa, 2),
            omsetPos: $omsetPos,
            totalOmset: $totalOmset,
            labaKotorPos: round($labaKotorPos, 2),
            totalJamTerpakai: round($totalJamTerpakai, 2),
            okupansiKeseluruhan: $okupansiKeseluruhan,
            totalTerbayar: round($totalTerbayar, 2),
            totalPiutang: $totalPiutang,
            kinerjaLapangan: $kinerjaLapangan,
            rekapKategoriPos: $rekapKategoriPos,
        );
    }

    /**
     * @return Collection<int, Booking>
     */
    public function bookingsInRange(Carbon $mulai, Carbon $akhir): Collection
    {
        return Booking::query()
            ->with('lapangan')
            ->aktif()
            ->whereBetween('tanggal', [
                $mulai->copy()->timezone('Asia/Makassar')->toDateString(),
                $akhir->copy()->timezone('Asia/Makassar')->toDateString(),
            ])
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();
    }

    /**
     * @return Collection<int, TransaksiPos>
     */
    public function posTransactionsInRange(Carbon $mulai, Carbon $akhir): Collection
    {
        $start = $mulai->copy()->timezone('Asia/Makassar')->startOfDay()->format('Y-m-d H:i:s');
        $end = $akhir->copy()->timezone('Asia/Makassar')->startOfDay()->addDay()->format('Y-m-d H:i:s');

        return TransaksiPos::query()
            ->where('tanggal', '>=', $start)
            ->where('tanggal', '<', $end)
            ->orderBy('tanggal')
            ->get();
    }
}
