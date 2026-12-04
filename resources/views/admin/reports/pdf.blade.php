<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan {{ $summary->mulai }} - {{ $summary->akhir }}</title>
    <style>
        @page { margin: 20mm 15mm 20mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #22261F; }
        .kop { border-bottom: 2px solid #1B4A3F; padding-bottom: 8px; margin-bottom: 12px; width: 100%; }
        .kop td { vertical-align: middle; }
        .judul { text-align: center; font-size: 13px; font-weight: bold; color: #1B4A3F; margin: 10px 0 4px 0; }
        .subjudul { text-align: center; font-size: 9px; color: #555; margin-bottom: 12px; }
        .kpi-grid { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin-bottom: 12px; }
        .kpi-box { border: 1px solid #D9D4C5; background: #F7F4EC; padding: 8px; width: 25%; }
        .kpi-label { font-size: 8px; text-transform: uppercase; color: #555; }
        .kpi-val { font-size: 12px; font-weight: bold; color: #1B4A3F; margin-top: 3px; }
        h3 { font-size: 11px; color: #1B4A3F; margin: 12px 0 5px 0; border-left: 3px solid #B98B4E; padding-left: 6px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th, table.data td { border: 1px solid #D9D4C5; padding: 5px 6px; font-size: 9px; }
        table.data th { background: #1B4A3F; color: #F7F4EC; text-align: left; }
        .text-right { text-align: right; }
        .total-row td { font-weight: bold; background: #F1EDE0; }
        .ttd { width: 100%; margin-top: 24px; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; font-size: 9.5px; }
        .ttd-space { height: 50px; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            @if ($logoDataUri !== null)
                <td style="width: 56px;">
                    <img src="{{ $logoDataUri }}" alt="Logo" style="width: 48px; height: 48px; object-fit: contain;">
                </td>
            @endif
            <td>
                <div style="font-size: 14px; font-weight: bold; color: #1B4A3F;">{{ $settings['nama_desa'] }}</div>
                <div style="font-size: 9px; color: #444;">{{ $settings['alamat'] }}</div>
                <div style="font-size: 9px; color: #444;">WhatsApp: +{{ $settings['nomor_wa_admin'] }}</div>
            </td>
        </tr>
    </table>

    <div class="judul">LAPORAN KEUANGAN &amp; OKUPANSI LAPANGAN</div>
    <div class="subjudul">Periode: {{ $summary->mulai }} s.d. {{ $summary->akhir }} | Dicetak: {{ $printedAt }}</div>

    <table class="kpi-grid">
        <tr>
            <td class="kpi-box">
                <div class="kpi-label">Omset Sewa</div>
                <div class="kpi-val">Rp {{ \App\Support\Rupiah::format($summary->omsetSewa) }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Omset POS</div>
                <div class="kpi-val">Rp {{ \App\Support\Rupiah::format($summary->omsetPos) }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Total Omset</div>
                <div class="kpi-val">Rp {{ \App\Support\Rupiah::format($summary->totalOmset) }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Okupansi / Laba POS</div>
                <div class="kpi-val">{{ $summary->okupansiKeseluruhan }}% / Rp {{ \App\Support\Rupiah::format($summary->labaKotorPos) }}</div>
            </td>
        </tr>
    </table>

    <h3>1. Kinerja per Lapangan</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Lapangan</th>
                <th>Status</th>
                <th class="text-right">Booking</th>
                <th class="text-right">Jam</th>
                <th class="text-right">Omset</th>
                <th class="text-right">Okupansi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($summary->kinerjaLapangan as $lap)
                <tr>
                    <td>{{ $lap['kode_lapangan'] }}</td>
                    <td>{{ $lap['nama_lapangan'] }}</td>
                    <td>{{ $lap['status'] }}</td>
                    <td class="text-right">{{ $lap['total_booking'] }}</td>
                    <td class="text-right">{{ $lap['total_jam'] }}</td>
                    <td class="text-right">Rp {{ \App\Support\Rupiah::format($lap['omset']) }}</td>
                    <td class="text-right">{{ $lap['okupansi'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>2. Rekap Penjualan POS per Kategori</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Kategori</th>
                <th class="text-right">Qty Terjual</th>
                <th class="text-right">Omset</th>
                <th class="text-right">Estimasi Laba</th>
            </tr>
        </thead>
        <tbody>
            @php
                $sumQty = 0;
                $sumOmsetPos = 0.0;
                $sumLabaPos = 0.0;
            @endphp
            @foreach ($summary->rekapKategoriPos as $kat)
                @php
                    $sumQty += $kat['qty'];
                    $sumOmsetPos += $kat['omset'];
                    $sumLabaPos += $kat['laba'];
                @endphp
                <tr>
                    <td>{{ $kat['kategori'] }}</td>
                    <td class="text-right">{{ $kat['qty'] }}</td>
                    <td class="text-right">Rp {{ \App\Support\Rupiah::format($kat['omset']) }}</td>
                    <td class="text-right">Rp {{ \App\Support\Rupiah::format($kat['laba']) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td>Total</td>
                <td class="text-right">{{ $sumQty }}</td>
                <td class="text-right">Rp {{ \App\Support\Rupiah::format($sumOmsetPos) }}</td>
                <td class="text-right">Rp {{ \App\Support\Rupiah::format($sumLabaPos) }}</td>
            </tr>
        </tbody>
    </table>

    <h3>3. Data Transaksi Booking</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Lapangan</th>
                <th>Pemesan</th>
                <th>Pembayaran</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $b)
                <tr>
                    <td>{{ $b->kode_booking }}</td>
                    <td>{{ $b->tanggal->format('Y-m-d') }}</td>
                    <td>{{ substr($b->jam_mulai, 0, 5) }}-{{ substr($b->jam_selesai, 0, 5) }}</td>
                    <td>{{ $b->lapangan->nama_lapangan }}</td>
                    <td>{{ $b->nama_pemesan }}</td>
                    <td>{{ $b->status_pembayaran->value }}</td>
                    <td class="text-right">Rp {{ \App\Support\Rupiah::format($b->total_harga) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Tidak ada data booking pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td>
                <div>Dibuat Oleh,</div>
                <div>Petugas Kasir / Admin</div>
                <div class="ttd-space"></div>
                <div>( ________________________ )</div>
            </td>
            <td>
                <div>Gianyar, {{ now('Asia/Makassar')->format('d/m/Y') }}</div>
                <div>Mengetahui, Pengelola</div>
                <div class="ttd-space"></div>
                <div><strong>{{ $settings['atas_nama_rekening'] }}</strong></div>
            </td>
        </tr>
    </table>

    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_text(250, 815, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", null, 8, array(0.3, 0.3, 0.3));
        }
    </script>
</body>
</html>
