<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Services\ReportService;
use App\Services\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, ReportService $reportService): View
    {
        [$mulai, $akhir] = $request->dateRange();
        $summary = $reportService->summary($mulai, $akhir);

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 5;
        $kategoriCollection = collect($summary->rekapKategoriPos);
        $kategoriPaginator = new LengthAwarePaginator(
            $kategoriCollection->forPage($page, $perPage)->values(),
            $kategoriCollection->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.reports.index', [
            'summary' => $summary,
            'kategoriPaginator' => $kategoriPaginator,
        ]);
    }

    public function pdf(
        ReportFilterRequest $request,
        ReportService $reportService,
        SettingService $settingService
    ): Response {
        [$mulai, $akhir] = $request->dateRange();
        $summary = $reportService->summary($mulai, $akhir);
        $bookings = $reportService->bookingsInRange($mulai, $akhir);
        $settings = $settingService->all();

        $logoDataUri = $this->resolvePdfLogo($settings['logo_url'] ?? '');

        $pdf = Pdf::loadView('admin.reports.pdf', [
            'summary' => $summary,
            'bookings' => $bookings,
            'settings' => $settings,
            'logoDataUri' => $logoDataUri,
            'printedAt' => now('Asia/Makassar')->format('d/m/Y H:i').' WITA',
        ])->setPaper('a4', 'portrait');

        $filename = "Laporan_Keuangan_SorgaDesa_{$summary->mulai}_{$summary->akhir}.pdf";

        return $pdf->download($filename);
    }

    public function csv(ReportFilterRequest $request, ReportService $reportService): StreamedResponse
    {
        [$mulai, $akhir] = $request->dateRange();
        $summary = $reportService->summary($mulai, $akhir);
        $bookings = $reportService->bookingsInRange($mulai, $akhir);
        $posTransactions = $reportService->posTransactionsInRange($mulai, $akhir);

        $filename = "Laporan_Keuangan_SorgaDesa_{$summary->mulai}_{$summary->akhir}.csv";

        return response()->streamDownload(function () use ($summary, $bookings, $posTransactions): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM agar Excel membaca karakter dengan benar
            fwrite($out, "\xEF\xBB\xBF");

            // 1. Metadata
            fputcsv($out, ['LAPORAN KEUANGAN & OKUPANSI SORGA DESA BELEGA']);
            fputcsv($out, ['Periode', "{$summary->mulai} s.d. {$summary->akhir}"]);
            fputcsv($out, ['Dicetak Pada', now('Asia/Makassar')->format('Y-m-d H:i:s').' WITA']);
            fputcsv($out, []);

            // 2. Ringkasan KPI
            fputcsv($out, ['RINGKASAN KPI']);
            fputcsv($out, ['Omset Sewa Lapangan', (string) $summary->omsetSewa]);
            fputcsv($out, ['Omset POS', (string) $summary->omsetPos]);
            fputcsv($out, ['Total Omset', (string) $summary->totalOmset]);
            fputcsv($out, ['Estimasi Laba Kotor POS', (string) $summary->labaKotorPos]);
            fputcsv($out, ['Total Jam Terpakai', (string) $summary->totalJamTerpakai]);
            fputcsv($out, ['Okupansi Keseluruhan (%)', (string) $summary->okupansiKeseluruhan]);
            fputcsv($out, []);

            // 3. Kinerja Lapangan
            fputcsv($out, ['KINERJA PER LAPANGAN']);
            fputcsv($out, ['Kode', 'Nama Lapangan', 'Status', 'Total Booking', 'Total Jam', 'Omset', 'Okupansi (%)']);
            foreach ($summary->kinerjaLapangan as $lap) {
                fputcsv($out, array_map($this->csvCell(...), [
                    $lap['kode_lapangan'],
                    $lap['nama_lapangan'],
                    $lap['status'],
                    $lap['total_booking'],
                    $lap['total_jam'],
                    $lap['omset'],
                    $lap['okupansi'],
                ]));
            }
            fputcsv($out, []);

            // 4. Kategori POS
            fputcsv($out, ['PENJUALAN POS PER KATEGORI']);
            fputcsv($out, ['Kategori', 'Qty Terjual', 'Omset', 'Estimasi Laba']);
            foreach ($summary->rekapKategoriPos as $kat) {
                fputcsv($out, [$kat['kategori'], $kat['qty'], $kat['omset'], $kat['laba']]);
            }
            fputcsv($out, []);

            // 5. Data Booking (memakai no_hp sesuai FR-RPT-06)
            fputcsv($out, ['DATA BOOKING']);
            fputcsv($out, ['Kode Booking', 'Tanggal', 'Jam', 'Lapangan', 'Nama Pemesan', 'no_hp', 'Sumber', 'Status Booking', 'Status Pembayaran', 'Nominal Dibayar', 'Total Harga']);
            foreach ($bookings as $b) {
                fputcsv($out, array_map($this->csvCell(...), [
                    $b->kode_booking,
                    $b->tanggal->format('Y-m-d'),
                    substr($b->jam_mulai, 0, 5).'-'.substr($b->jam_selesai, 0, 5),
                    $b->lapangan->nama_lapangan,
                    $b->nama_pemesan,
                    $b->no_hp,
                    $b->sumber_booking->value,
                    $b->status_booking->value,
                    $b->status_pembayaran->value,
                    $b->nominal_dibayar,
                    $b->total_harga,
                ]));
            }
            fputcsv($out, []);

            // 6. Data Transaksi POS (tanpa kolom Nominal Bayar/Kembalian)
            fputcsv($out, ['DATA TRANSAKSI POS']);
            fputcsv($out, ['Kode Transaksi', 'Tanggal', 'Kasir', 'Konsumen', 'Metode Bayar', 'Total Belanja']);
            foreach ($posTransactions as $trx) {
                fputcsv($out, array_map($this->csvCell(...), [
                    $trx->kode_transaksi,
                    $trx->tanggal->format('Y-m-d H:i:s'),
                    $trx->kasir_nama,
                    $trx->nama_konsumen ?? '-',
                    $trx->metode_bayar->value,
                    $trx->total_belanja,
                ]));
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Netralkan sel CSV yang berpotensi dieksekusi sebagai formula oleh Excel
     * (CSV/formula injection): awalan "=", "+", "-", "@", TAB, atau CR.
     */
    private function csvCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        $trimmed = ltrim($value);

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function resolvePdfLogo(string $logoUrl): ?string
    {
        if ($logoUrl === '') {
            return null;
        }

        $path = parse_url($logoUrl, PHP_URL_PATH);
        if (! is_string($path) || ! str_starts_with($path, '/storage/')) {
            return null;
        }

        $relative = substr($path, strlen('/storage/'));
        if (! Storage::disk('public')->exists($relative)) {
            return null;
        }

        $ext = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        if (! in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($relative);
        if ($bytes === null) {
            return null;
        }

        $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
