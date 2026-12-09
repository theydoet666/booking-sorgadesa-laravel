@php
    use App\Support\Rupiah;

    $brandName = $settings['nama_desa'] ?? 'Sorga Desa Belega';
    $alamat = $settings['alamat'] ?? '';
    $wa = $settings['nomor_wa_admin'] ?? '';
    $logoUrl = $settings['logo_url'] ?? '';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $transaksi->kode_transaksi }}</title>
    <style>
        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #f2f2f2;
        }

        body {
            font-family: 'Courier New', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 10px;
            line-height: 1.4;
            color: #000;
        }

        .struk {
            width: 58mm;
            margin: 10px auto;
            padding: 4mm 3mm;
            background: #fff;
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .muted { color: #333; }

        .logo {
            display: block;
            margin: 0 auto 3px;
            max-width: 22mm;
            max-height: 22mm;
            object-fit: contain;
        }

        .brand {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .alamat { font-size: 9px; }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .meta { font-size: 9px; }
        .meta .row { display: flex; justify-content: space-between; gap: 6px; }
        .meta .row span:first-child { white-space: nowrap; }

        .items { width: 100%; border-collapse: collapse; }
        .items td { padding: 1px 0; vertical-align: top; font-size: 9.5px; }
        .items .nama { padding-top: 4px; }
        .items .qty { font-size: 9px; }

        .totals { font-size: 10px; }
        .totals .row { display: flex; justify-content: space-between; gap: 6px; }
        .totals .grand { font-size: 12px; font-weight: bold; }

        .footer {
            margin-top: 8px;
            text-align: center;
            font-size: 9px;
        }

        .actions {
            max-width: 58mm;
            margin: 0 auto 16px;
            display: flex;
            gap: 6px;
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
        }

        .actions button {
            flex: 1;
            padding: 8px 10px;
            border: 1px solid #c9c4b4;
            border-radius: 8px;
            background: #fff;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .actions button.primary {
            background: #1B4A3F;
            border-color: #1B4A3F;
            color: #F7F4EC;
        }

        @page {
            size: 58mm auto;
            margin: 0;
        }

        @media print {
            html, body { background: #fff; }
            .struk { margin: 0; padding: 2mm 3mm; width: 58mm; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="struk">
        <div class="center">
            @if ($logoUrl !== '')
                <img src="{{ $logoUrl }}" alt="Logo" class="logo" onerror="this.style.display='none'">
            @endif
            <div class="brand">{{ $brandName }}</div>
            @if ($alamat !== '')
                <div class="alamat">{{ $alamat }}</div>
            @endif
            @if ($wa !== '')
                <div class="alamat">WA: +{{ ltrim($wa, '+') }}</div>
            @endif
        </div>

        <div class="divider"></div>

        <div class="meta">
            <div class="row"><span>No. Transaksi</span><span class="bold">{{ $transaksi->kode_transaksi }}</span></div>
            <div class="row"><span>Tanggal</span><span>{{ $transaksi->tanggal->format('d/m/Y H:i') }} WITA</span></div>
            <div class="row"><span>Kasir</span><span>{{ $transaksi->kasir_nama }}</span></div>
            @if ($transaksi->nama_konsumen)
                <div class="row"><span>Konsumen</span><span>{{ $transaksi->nama_konsumen }}</span></div>
            @endif
            @if ($booking)
                <div class="row"><span>Booking</span><span>{{ $booking->kode_booking }}</span></div>
            @endif
        </div>

        <div class="divider"></div>

        <table class="items">
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td colspan="2" class="nama">{{ $item->produk?->nama_produk ?? 'Produk #'.$item->produk_id }}</td>
                    </tr>
                    <tr>
                        <td class="qty muted">{{ $item->qty }} x {{ Rupiah::format($item->harga_satuan) }}</td>
                        <td class="right">{{ Rupiah::format($item->subtotal) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="divider"></div>

        <div class="totals">
            <div class="row grand"><span>TOTAL</span><span>{{ Rupiah::formatRp($transaksi->total_belanja) }}</span></div>
            <div class="row"><span>Metode</span><span>{{ $transaksi->metode_bayar->value }}</span></div>
            @if ($transaksi->nominal_bayar !== null)
                <div class="row"><span>Diterima</span><span>{{ Rupiah::formatRp($transaksi->nominal_bayar) }}</span></div>
                <div class="row"><span>Kembali</span><span>{{ Rupiah::formatRp($transaksi->kembalian ?? 0) }}</span></div>
            @endif
        </div>

        <div class="divider"></div>

        <div class="footer">
            <p class="bold" style="margin: 0 0 2px;">Terima Kasih</p>
            <p style="margin: 0;">Barang yang sudah dibeli<br>tidak dapat ditukar/dikembalikan.</p>
            <p style="margin: 6px 0 0;">{{ $brandName }}</p>
        </div>
    </div>

    <div class="actions no-print">
        <button type="button" class="primary" onclick="window.print()">Cetak Lagi</button>
        <button type="button" onclick="window.close()">Tutup</button>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                window.focus();
                window.print();
            }, 300);
        });
    </script>
</body>
</html>
