@extends('receipts.layout')

@section('title', 'Bukti Booking '.$booking->kode_booking)

@section('content')
    @php
        $sisa = $booking->sisaTagihan();
        $dibatalkan = $booking->status_booking === \App\Enums\StatusBooking::Dibatalkan;
        $tanggal = $booking->tanggal->copy()->locale('id')->translatedFormat('l, d F Y');
        $durasiJam = \App\Support\TimeSlots::durationHours($booking->jam_mulai, $booking->jam_selesai);
        $durasiLabel = rtrim(rtrim(number_format($durasiJam, 2, ',', '.'), '0'), ',');
        $stamp = $dibatalkan ? 'Dibatalkan' : $booking->status_pembayaran->value;
    @endphp

    <div class="divider"></div>

    <div class="center">
        <div class="doc-title">Bukti Booking Lapangan</div>
        <div class="mt bold">{{ $booking->kode_booking }}</div>
    </div>

    <div class="divider"></div>

    <div class="meta">
        <div class="row"><span>Pemesan</span><span class="bold">{{ $booking->nama_pemesan }}</span></div>
        <div class="row"><span>No. HP</span><span>{{ $booking->no_hp }}</span></div>
        <div class="row"><span>Sumber</span><span>{{ $booking->sumber_booking->value }}</span></div>
    </div>

    <div class="divider"></div>

    <div class="meta">
        <div class="row"><span>Lapangan</span><span class="bold">{{ $booking->lapangan?->nama_lapangan ?? '-' }}</span></div>
        <div class="row"><span>Tanggal</span><span class="right">{{ $tanggal }}</span></div>
        <div class="row"><span>Jam</span><span>{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }}</span></div>
        <div class="row"><span>Durasi</span><span>{{ $durasiLabel }} jam</span></div>
    </div>

    <div class="divider"></div>

    <div class="kv">
        <div class="row grand"><span>TOTAL</span><span>{{ \App\Support\Rupiah::formatRp($booking->total_harga) }}</span></div>
        <div class="row"><span>Status Booking</span><span>{{ $booking->status_booking->value }}</span></div>
        <div class="row"><span>Pembayaran</span><span>{{ $booking->status_pembayaran->value }}</span></div>
        <div class="row"><span>Dibayar</span><span>{{ \App\Support\Rupiah::formatRp($booking->nominal_dibayar) }}</span></div>
        <div class="row"><span>Sisa</span><span class="bold">{{ \App\Support\Rupiah::formatRp($sisa) }}</span></div>
        <div class="center"><span class="stamp {{ $dibatalkan ? 'stamp--danger' : '' }}">{{ $stamp }}</span></div>
    </div>

    @if ($booking->pembayaran->isNotEmpty())
        <div class="divider"></div>
        <div class="meta">
            <div class="bold">Riwayat Pembayaran</div>
            @foreach ($booking->pembayaran as $bayar)
                <div class="row">
                    <span>{{ $bayar->tanggal->format('d/m H:i') }}</span>
                    <span>{{ \App\Support\Rupiah::formatRp($bayar->nominal) }} ({{ $bayar->metode_bayar->value }})</span>
                </div>
            @endforeach
        </div>
    @endif

    @if ($sisa > 0 && ! $dibatalkan)
        <div class="divider"></div>
        <div class="meta">
            <div class="bold">Sisa Pembayaran</div>
            <div class="row"><span>Transfer</span><span>{{ $settings['nama_bank'] ?? '-' }}</span></div>
            <div class="row"><span>No. Rek</span><span>{{ $settings['nomor_rekening'] ?? '-' }}</span></div>
            <div class="row"><span>A.N.</span><span>{{ $settings['atas_nama_rekening'] ?? '-' }}</span></div>
            @if (! empty($settings['qris_image_url']))
                <img src="{{ $settings['qris_image_url'] }}" alt="QRIS" class="qr" onerror="this.style.display='none'">
            @endif
        </div>
    @endif

    @if ($booking->catatan !== null && $booking->catatan !== '')
        <div class="divider"></div>
        <div class="meta">
            <div class="bold">Catatan</div>
            <div>{{ $booking->catatan }}</div>
        </div>
    @endif

    <div class="divider"></div>

    <div class="footer">
        <p class="bold" style="margin: 0 0 2px;">Terima Kasih</p>
        <p style="margin: 0;">Harap datang 15 menit sebelum jadwal.<br>Tunjukkan bukti booking ini kepada petugas.</p>
        <p style="margin: 6px 0 0;">{{ $settings['nama_desa'] ?? '' }}</p>
        <p style="margin: 2px 0 0;">Dicetak: {{ now('Asia/Makassar')->format('d/m/Y H:i') }} WITA</p>
    </div>
@endsection
