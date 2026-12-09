@php
    use App\Enums\StatusBooking;
    use App\Enums\StatusPembayaran;
    use App\Support\Rupiah;
    use App\Support\TimeSlots;

    $brandName = $settings['nama_desa'] ?? 'Sorga Desa Belega';
    $alamat = $settings['alamat'] ?? '';
    $wa = $settings['nomor_wa_admin'] ?? '';
    $logoUrl = $settings['logo_url'] ?? '';
    $dibatalkan = $booking->status_booking === StatusBooking::Dibatalkan;
    $sisa = $booking->sisaTagihan();
    $tanggal = $booking->tanggal->copy()->locale('id')->translatedFormat('l, d F Y');
    $jamMulai = substr($booking->jam_mulai, 0, 5);
    $jamSelesai = substr($booking->jam_selesai, 0, 5);
    $durasi = TimeSlots::durationHours($booking->jam_mulai, $booking->jam_selesai);
    $durasiLabel = rtrim(rtrim(number_format($durasi, 2, ',', '.'), '0'), ',');
    $statusBooking = $booking->status_booking->value;
    $stampClass = match ($booking->status_booking) {
        StatusBooking::Dibatalkan => 'is-danger',
        StatusBooking::Pending => 'is-pending',
        default => 'is-ok',
    };
    $bayarClass = match ($booking->status_pembayaran) {
        StatusPembayaran::Lunas => 'is-ok',
        StatusPembayaran::DP => 'is-pending',
        default => 'is-muted',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Booking {{ $booking->kode_booking }} — {{ $brandName }}</title>
    <meta name="robots" content="noindex, nofollow">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=IBM+Plex+Mono:wght@400;600&family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/booking-proof.js'])

    <style>
        :root {
            --vp-ink: #0a0a0a;
            --vp-paper: #fff8e7;
            --vp-lime: #d9ff3f;
            --vp-green: #1f8f45;
            --vp-red: #d92d20;
            --vp-orange: #d97a00;
            --vp-muted: #d8d2c4;
            --vp-display: 'Archivo Black', ui-sans-serif, system-ui, sans-serif;
            --vp-body: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
            --vp-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 24px 16px 48px;
            background-color: var(--vp-paper);
            background-image:
                linear-gradient(90deg, rgba(10, 10, 10, 0.05) 1px, transparent 1px),
                linear-gradient(rgba(10, 10, 10, 0.05) 1px, transparent 1px);
            background-size: 24px 24px;
            color: var(--vp-ink);
            font-family: var(--vp-body);
            -webkit-font-smoothing: antialiased;
        }

        .vp-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            max-width: 860px;
            margin: 0 auto 20px;
        }

        .vp-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--vp-ink);
            font-family: var(--vp-mono);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .vp-back:hover { text-decoration: underline; }

        .vp-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .vp-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border: 3px solid var(--vp-ink);
            background: #fff;
            box-shadow: 3px 3px 0 var(--vp-ink);
            color: var(--vp-ink);
            font-family: var(--vp-mono);
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            cursor: pointer;
            transition: transform 0.1s ease, box-shadow 0.1s ease;
        }

        .vp-btn:hover { transform: translate(-1px, -1px); box-shadow: 4px 4px 0 var(--vp-ink); }
        .vp-btn:active { transform: translate(2px, 2px); box-shadow: 1px 1px 0 var(--vp-ink); }
        .vp-btn:disabled { opacity: 0.55; cursor: wait; transform: none; box-shadow: 3px 3px 0 var(--vp-ink); }
        .vp-btn--primary { background: var(--vp-lime); }

        .vp-stage {
            display: flex;
            justify-content: center;
        }

        .vp-card {
            position: relative;
            width: 430px;
            max-width: 100%;
            border: 3px solid var(--vp-ink);
            background: var(--vp-paper);
            box-shadow: 10px 10px 0 var(--vp-ink);
            overflow: hidden;
        }

        .vp-head {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 18px;
            background: var(--vp-ink);
            color: var(--vp-paper);
        }

        .vp-logo {
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            width: 44px;
            height: 44px;
            border: 2px solid var(--vp-paper);
            background: var(--vp-paper);
            overflow: hidden;
        }

        .vp-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .vp-logo span {
            color: var(--vp-ink);
            font-family: var(--vp-display);
            font-size: 16px;
            line-height: 1;
        }

        .vp-brand {
            min-width: 0;
        }

        .vp-brand strong {
            display: block;
            font-family: var(--vp-display);
            font-size: 15px;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            line-height: 1.15;
        }

        .vp-brand small {
            display: block;
            margin-top: 2px;
            color: rgba(255, 248, 231, 0.72);
            font-size: 10px;
            letter-spacing: 0.05em;
        }

        .vp-title {
            padding: 14px 18px 12px;
            border-bottom: 3px solid var(--vp-ink);
        }

        .vp-title .eyebrow {
            display: inline-block;
            padding: 3px 8px;
            background: var(--vp-lime);
            border: 2px solid var(--vp-ink);
            font-family: var(--vp-mono);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .vp-title h1 {
            margin: 10px 0 0;
            font-family: var(--vp-display);
            font-size: 25px;
            font-weight: 400;
            letter-spacing: -0.01em;
            line-height: 1.05;
            text-transform: uppercase;
        }

        .vp-ticket {
            display: flex;
            align-items: stretch;
            gap: 14px;
            padding: 16px 18px;
        }

        .vp-code {
            display: flex;
            flex: 1 1 auto;
            min-width: 0;
            flex-direction: column;
            justify-content: center;
            gap: 6px;
        }

        .vp-label {
            font-family: var(--vp-mono);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: rgba(10, 10, 10, 0.55);
        }

        .vp-code strong {
            font-family: var(--vp-mono);
            font-size: 19px;
            font-weight: 600;
            letter-spacing: 0.01em;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }

        .vp-stamp {
            align-self: flex-start;
            display: inline-block;
            margin-top: 4px;
            padding: 4px 10px;
            border: 2px solid var(--vp-ink);
            font-family: var(--vp-mono);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            transform: rotate(-3deg);
            box-shadow: 2px 2px 0 var(--vp-ink);
        }

        .vp-stamp.is-ok { background: var(--vp-lime); }
        .vp-stamp.is-pending { background: #ffd166; }
        .vp-stamp.is-danger { background: var(--vp-red); color: #fff; }

        .vp-qr {
            flex: 0 0 auto;
            width: 150px;
            border: 3px solid var(--vp-ink);
            background: #fff;
            box-shadow: 5px 5px 0 var(--vp-lime);
            padding: 6px;
            text-align: center;
        }

        .vp-qr svg {
            display: block;
            width: 100%;
            height: auto;
        }

        .vp-qr span {
            display: block;
            margin-top: 3px;
            font-family: var(--vp-mono);
            font-size: 8px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: rgba(10, 10, 10, 0.65);
        }

        .vp-perf {
            position: relative;
            height: 0;
            margin: 0 18px;
            border-top: 2px dashed var(--vp-ink);
        }

        .vp-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px 14px;
            padding: 16px 18px 14px;
        }

        .vp-field {
            min-width: 0;
        }

        .vp-field .vp-label { display: block; margin-bottom: 3px; }

        .vp-field p {
            margin: 0;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.3;
            overflow-wrap: anywhere;
        }

        .vp-field p.mono {
            font-family: var(--vp-mono);
            font-size: 12px;
        }

        .vp-pay {
            margin: 0 18px 14px;
            border: 3px solid var(--vp-ink);
            background: #fff;
        }

        .vp-pay-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 10px;
            border-bottom: 2px solid var(--vp-ink);
            background: var(--vp-ink);
            color: var(--vp-paper);
        }

        .vp-pay-head span {
            font-family: var(--vp-mono);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .vp-badge {
            padding: 2px 8px;
            border: 2px solid currentColor;
            font-family: var(--vp-mono);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .vp-pay-head .vp-badge.is-ok { background: var(--vp-lime); color: var(--vp-ink); border-color: var(--vp-lime); }
        .vp-pay-head .vp-badge.is-pending { background: #ffd166; color: var(--vp-ink); border-color: #ffd166; }
        .vp-pay-head .vp-badge.is-muted { background: var(--vp-muted); color: var(--vp-ink); border-color: var(--vp-muted); }

        .vp-money {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            padding: 10px;
        }

        .vp-money div {
            min-width: 0;
        }

        .vp-money dt {
            font-family: var(--vp-mono);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: rgba(10, 10, 10, 0.55);
        }

        .vp-money dd {
            margin: 2px 0 0;
            font-family: var(--vp-mono);
            font-size: 14px;
            font-weight: 600;
        }

        .vp-money dd.is-total { font-size: 17px; }
        .vp-money dd.is-due { color: var(--vp-red); }
        .vp-money dd.is-paid { color: var(--vp-green); }

        .vp-note {
            margin: 0;
            padding: 8px 10px;
            border-top: 2px dashed var(--vp-ink);
            font-size: 10.5px;
            line-height: 1.45;
            color: rgba(10, 10, 10, 0.78);
        }

        .vp-note strong { color: var(--vp-ink); }

        .vp-void {
            margin: 0 18px 14px;
            padding: 8px 10px;
            border: 3px solid var(--vp-red);
            background: rgba(217, 45, 32, 0.08);
            color: var(--vp-red);
            font-size: 11px;
            font-weight: 600;
        }

        .vp-foot {
            padding: 12px 18px 16px;
            border-top: 3px solid var(--vp-ink);
            background: var(--vp-lime);
        }

        .vp-foot p {
            margin: 0;
            font-size: 10.5px;
            font-weight: 500;
            line-height: 1.45;
        }

        .vp-foot p + p { margin-top: 6px; }

        .vp-foot .meta {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 4px 10px;
            margin-top: 8px;
            font-family: var(--vp-mono);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        @media (max-width: 480px) {
            .vp-ticket { flex-direction: column; }
            .vp-qr { width: 100%; max-width: 180px; margin: 0 auto; }
            .vp-grid { grid-template-columns: 1fr; }
            .vp-money { grid-template-columns: 1fr; }
        }

        @media print {
            @page { size: A5 portrait; margin: 8mm; }

            body {
                padding: 0;
                background: #fff;
                background-image: none;
            }

            .vp-toolbar { display: none !important; }
            .vp-stage { display: block; }
            .vp-card {
                width: 100%;
                max-width: 132mm;
                margin: 0 auto;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="vp-toolbar">
        <a href="{{ url('/') }}" class="vp-back">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
            Kembali
        </a>

        <div class="vp-actions">
            <button
                type="button"
                class="vp-btn vp-btn--primary"
                data-save-proof
                data-filename="bukti-booking-{{ $booking->kode_booking }}.png"
            >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/>
                </svg>
                <span data-proof-label>Simpan PNG</span>
            </button>
            <button type="button" class="vp-btn" onclick="window.print()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M6 14h12v7H6z"/>
                </svg>
                Cetak
            </button>
            <button type="button" class="vp-btn" onclick="window.close()">
                Tutup
            </button>
        </div>
    </div>

    <main class="vp-stage">
        <article class="vp-card" data-proof-card>
            <header class="vp-head">
                <div class="vp-logo">
                    @if ($logoUrl !== '')
                        <img src="{{ $logoUrl }}" alt="Logo {{ $brandName }}" onerror="this.style.display='none'; this.nextElementSibling.style.display='grid'">
                        <span style="display:none">{{ mb_substr(trim($brandName), 0, 1) }}</span>
                    @else
                        <span>{{ mb_substr(trim($brandName), 0, 1) }}</span>
                    @endif
                </div>
                <div class="vp-brand">
                    <strong>{{ $brandName }}</strong>
                    <small>
                        @if ($alamat !== '')
                            {{ $alamat }}
                        @elseif ($wa !== '')
                            WA {{ ltrim($wa, '+') }}
                        @endif
                    </small>
                </div>
            </header>

            <div class="vp-title">
                <span class="eyebrow">Bukti Resmi</span>
                <h1>Bukti Booking Lapangan</h1>
            </div>

            <section class="vp-ticket">
                <div class="vp-code">
                    <span class="vp-label">ID Booking</span>
                    <strong>{{ $booking->kode_booking }}</strong>
                    <span class="vp-stamp {{ $stampClass }}">{{ $statusBooking }}</span>
                </div>
                <div class="vp-qr" data-proof-qr>
                    {!! $qrSvg !!}
                    <span>Scan saat datang</span>
                </div>
            </section>

            <div class="vp-perf" aria-hidden="true"></div>

            <section class="vp-grid">
                <div class="vp-field">
                    <span class="vp-label">Lapangan</span>
                    <p>{{ $booking->lapangan?->nama_lapangan ?? '-' }}</p>
                </div>
                <div class="vp-field">
                    <span class="vp-label">Tanggal</span>
                    <p>{{ $tanggal }}</p>
                </div>
                <div class="vp-field">
                    <span class="vp-label">Jam</span>
                    <p class="mono">{{ $jamMulai }} – {{ $jamSelesai }} WITA</p>
                </div>
                <div class="vp-field">
                    <span class="vp-label">Durasi</span>
                    <p class="mono">{{ $durasiLabel }} jam</p>
                </div>
                <div class="vp-field">
                    <span class="vp-label">Pemesan</span>
                    <p>{{ $booking->nama_pemesan }}</p>
                </div>
                <div class="vp-field">
                    <span class="vp-label">No. HP</span>
                    <p class="mono">{{ $booking->no_hp }}</p>
                </div>
            </section>

            <section class="vp-pay">
                <div class="vp-pay-head">
                    <span>Pembayaran</span>
                    <span class="vp-badge {{ $bayarClass }}">{{ $booking->status_pembayaran->value }}</span>
                </div>
                <dl class="vp-money">
                    <div>
                        <dt>Total</dt>
                        <dd class="is-total">{{ Rupiah::formatRp($booking->total_harga) }}</dd>
                    </div>
                    <div>
                        <dt>Dibayar</dt>
                        <dd class="{{ $dibatalkan ? '' : 'is-paid' }}">{{ Rupiah::formatRp($booking->nominal_dibayar) }}</dd>
                    </div>
                    <div>
                        <dt>Sisa Tagihan</dt>
                        <dd class="{{ $sisa > 0 && ! $dibatalkan ? 'is-due' : '' }}">{{ Rupiah::formatRp($sisa) }}</dd>
                    </div>
                    <div>
                        <dt>Sumber</dt>
                        <dd style="font-size:12px">{{ $booking->sumber_booking->value }}</dd>
                    </div>
                </dl>

                @if ($sisa > 0 && ! $dibatalkan && ! empty($settings['nomor_rekening']))
                    <p class="vp-note">
                        <strong>Sisa {{ Rupiah::formatRp($sisa) }}</strong> dapat dibayar di kasir atau transfer ke
                        <strong>{{ $settings['nama_bank'] ?? '-' }} {{ $settings['nomor_rekening'] }}</strong>
                        @if (! empty($settings['atas_nama_rekening']))
                            a.n. {{ $settings['atas_nama_rekening'] }}
                        @endif.
                    </p>
                @endif
            </section>

            @if ($dibatalkan)
                <div class="vp-void">
                    Booking ini sudah dibatalkan. Bukti ini hanya untuk arsip.
                </div>
            @endif

            @if ($booking->catatan !== null && $booking->catatan !== '')
                <div class="vp-void" style="border-color: var(--vp-ink); background: #fff; color: var(--vp-ink);">
                    Catatan: {{ $booking->catatan }}
                </div>
            @endif

            <footer class="vp-foot">
                <p><strong>Datang 15 menit lebih awal.</strong> Tunjukkan bukti ini — atau biarkan petugas scan QR di atas — untuk check-in.</p>
                <p>Simpan gambar bukti ini. Bukti sah tanpa tanda tangan.</p>
                <div class="meta">
                    <span>Dibuat {{ now('Asia/Makassar')->translatedFormat('d M Y H:i') }} WITA</span>
                    @if ($wa !== '')
                        <span>WA {{ ltrim($wa, '+') }}</span>
                    @endif
                </div>
            </footer>
        </article>
    </main>
</body>
</html>
