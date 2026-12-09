@extends('receipts.layout')

@section('title', 'Kuitansi '.$booking->kode_booking)

@section('content')
    @php
        $sisa = $booking->sisaTagihan();
        $nomor = 'KWT-'.str_pad((string) $urutan, 2, '0', STR_PAD_LEFT);
    @endphp

    <div class="divider"></div>

    <div class="center">
        <div class="doc-title">Kuitansi Pembayaran</div>
        <div class="mt bold">{{ $nomor }}</div>
    </div>

    <div class="divider"></div>

    <div class="meta">
        <div class="row"><span>Tanggal</span><span>{{ $pembayaran->tanggal->format('d/m/Y H:i') }} WITA</span></div>
        <div class="row"><span>Diterima dari</span><span class="bold">{{ $booking->nama_pemesan }}</span></div>
        <div class="row"><span>No. HP</span><span>{{ $booking->no_hp }}</span></div>
        <div class="row"><span>Booking</span><span>{{ $booking->kode_booking }}</span></div>
    </div>

    <div class="divider"></div>

    <div class="meta">
        <div class="row"><span>Lapangan</span><span>{{ $booking->lapangan?->nama_lapangan ?? '-' }}</span></div>
        <div class="row"><span>Jadwal</span><span>{{ $booking->tanggal->format('d/m/Y') }}</span></div>
        <div class="row"><span>Jam</span><span>{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }}</span></div>
    </div>

    <div class="divider"></div>

    <div class="kv">
        <div class="row grand"><span>NOMINAL</span><span>{{ \App\Support\Rupiah::formatRp($pembayaran->nominal) }}</span></div>
        <div class="row"><span>Metode</span><span>{{ $pembayaran->metode_bayar->value }}</span></div>
        @if ($pembayaran->catatan)
            <div class="row"><span>Catatan</span><span>{{ $pembayaran->catatan }}</span></div>
        @endif
        <div class="row"><span>Petugas</span><span>{{ $pembayaran->petugas_nama }}</span></div>
    </div>

    <div class="divider"></div>

    <div class="meta">
        <div class="row"><span>Total Booking</span><span>{{ \App\Support\Rupiah::formatRp($booking->total_harga) }}</span></div>
        <div class="row"><span>Sudah Dibayar</span><span>{{ \App\Support\Rupiah::formatRp($booking->nominal_dibayar) }}</span></div>
        <div class="row"><span>Sisa Tagihan</span><span class="bold">{{ \App\Support\Rupiah::formatRp($sisa) }}</span></div>
    </div>

    <div class="divider"></div>

    <div class="footer">
        <p class="bold" style="margin: 0 0 2px;">Terima Kasih</p>
        <p style="margin: 0;">Kuitansi ini sebagai bukti pembayaran<br>yang sah.</p>
        <p style="margin: 6px 0 0;">{{ $settings['nama_desa'] ?? '' }}</p>
        <p style="margin: 2px 0 0;">Dicetak: {{ now('Asia/Makassar')->format('d/m/Y H:i') }} WITA</p>
    </div>
@endsection
