@php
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
    <title>@yield('title', 'Struk') — {{ $brandName }}</title>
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
            position: relative;
            width: 58mm;
            margin: 10px auto;
            padding: 4mm 3mm;
            background: #fff;
            overflow: hidden;
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .muted { color: #333; }
        .mt { margin-top: 6px; }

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

        .doc-title {
            margin: 2px 0 0;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .meta { font-size: 9px; }
        .meta .row { display: flex; justify-content: space-between; gap: 6px; }
        .meta .row span:first-child { white-space: nowrap; }

        .kv { font-size: 10px; }
        .kv .row { display: flex; justify-content: space-between; gap: 6px; }
        .kv .grand { font-size: 12px; font-weight: bold; }

        .stamp {
            display: inline-block;
            margin-top: 6px;
            padding: 2px 8px;
            border: 2px dashed #000;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            transform: rotate(-4deg);
        }

        .stamp--danger { border-color: #a3241b; color: #a3241b; }

        .footer {
            margin-top: 8px;
            text-align: center;
            font-size: 9px;
        }

        .qr {
            display: block;
            margin: 4px auto 0;
            width: 34mm;
            height: auto;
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

        @yield('content')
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
