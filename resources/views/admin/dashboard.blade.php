@extends('layouts.admin')

@section('title', 'Ringkasan Operasional')

@section('content')
    <!-- Quick Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-wider text-rattan-gold font-semibold">Hari Ini</p>
            <p class="font-serif text-base font-bold text-court-green">{{ \App\Support\DateHelper::formatTanggalPanjang($today) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.bookings.index', ['open' => 'new']) }}" class="rounded-xl bg-court-green px-3.5 py-2 text-xs font-semibold text-shuttle-cream hover:bg-court-green/90 transition inline-flex items-center gap-1.5">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Booking Baru</span>
            </a>
            <a href="{{ route('admin.pos.index') }}" class="rounded-xl bg-rattan-gold px-3.5 py-2 text-xs font-semibold text-white hover:opacity-90 transition inline-flex items-center gap-1.5">
                <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                <span>Buka POS</span>
            </a>
            @can('view-reports')
                <a href="{{ route('admin.reports.index') }}" class="rounded-xl border border-chalk-line bg-white px-3.5 py-2 text-xs font-semibold text-net-charcoal hover:bg-chalk-line transition inline-flex items-center gap-1.5">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 text-court-green"></i>
                    <span>Laporan</span>
                </a>
            @endcan
            <a href="{{ route('admin.dashboard') }}" class="rounded-xl border border-chalk-line bg-white px-3.5 py-2 text-xs font-semibold text-net-charcoal hover:bg-chalk-line transition inline-flex items-center gap-1.5">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-court-green"></i>
                <span>Segarkan</span>
            </a>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-glass-card>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/65">Booking Hari Ini</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-court-green/10 text-court-green">
                    <i data-lucide="calendar-check" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="mt-3 font-mono text-2xl font-bold text-court-green">{{ $totalBookingHariIni }}</p>
            <p class="mt-1 text-xs text-net-charcoal/60">Tidak termasuk dibatalkan</p>
        </x-glass-card>

        <x-glass-card>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/65">Omset Hari Ini</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-smash-lime/40 text-court-green">
                    <i data-lucide="wallet" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="mt-3 font-mono text-2xl font-bold text-court-green"><x-currency :amount="$omsetHariIni" /></p>
            <p class="mt-1 text-xs text-net-charcoal/60">Sewa lapangan + transaksi POS</p>
        </x-glass-card>

        <x-glass-card>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/65">Okupansi Hari Ini</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rattan-gold/20 text-[#7A5423]">
                    <i data-lucide="activity" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="mt-3 font-mono text-2xl font-bold text-court-green">{{ $okupansiHariIni }}%</p>
            <p class="mt-1 text-xs text-net-charcoal/60">Dari kapasitas lapangan aktif</p>
        </x-glass-card>

        <x-glass-card>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/65">Stok Menipis</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-status-danger/15 text-status-danger">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="mt-3 font-mono text-2xl font-bold {{ $stokMenipisCount > 0 ? 'text-status-danger' : 'text-court-green' }}">{{ $stokMenipisCount }}</p>
            <p class="mt-1 text-xs text-net-charcoal/60">Produk aktif dengan stok &lt; {{ config('sorga.low_stock_threshold', 10) }}</p>
        </x-glass-card>
    </div>

    <!-- Tabel Booking Hari Ini -->
    <x-glass-card>
        <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-chalk-line">
            <h2 class="font-serif text-lg font-bold text-court-green">Jadwal Booking Hari Ini</h2>
            <a href="{{ route('admin.bookings.index', ['tanggal' => $today]) }}" class="text-xs font-semibold text-rattan-gold hover:text-court-green transition">
                Lihat Semua &rarr;
            </a>
        </div>

        @if ($bookingHariIni->isEmpty())
            <x-empty-state icon="calendar-x" title="Belum ada booking hari ini" description="Booking yang masuk untuk hari ini akan muncul di sini." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                            <th class="py-2.5 pr-4">Kode</th>
                            <th class="py-2.5 pr-4">Pemesan</th>
                            <th class="py-2.5 pr-4">Lapangan</th>
                            <th class="py-2.5 pr-4">Jam</th>
                            <th class="py-2.5 pr-4">Total</th>
                            <th class="py-2.5 pr-4">Pembayaran</th>
                            <th class="py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-chalk-line/70">
                        @foreach ($bookingHariIni as $b)
                            <tr class="hover:bg-white/60">
                                <td class="py-3 pr-4 font-mono text-xs font-semibold text-court-green whitespace-nowrap">{{ $b->kode_booking }}</td>
                                <td class="py-3 pr-4">
                                    <p class="font-semibold">{{ $b->nama_pemesan }}</p>
                                    <p class="text-xs font-mono text-net-charcoal/65">{{ $b->no_hp }}</p>
                                </td>
                                <td class="py-3 pr-4 whitespace-nowrap">{{ $b->lapangan->nama_lapangan }}</td>
                                <td class="py-3 pr-4 font-mono text-xs whitespace-nowrap">{{ substr($b->jam_mulai, 0, 5) }} - {{ substr($b->jam_selesai, 0, 5) }}</td>
                                <td class="py-3 pr-4 whitespace-nowrap"><x-currency :amount="$b->total_harga" /></td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    <x-badge :variant="$b->status_pembayaran->value">{{ $b->status_pembayaran->value }}</x-badge>
                                </td>
                                <td class="py-3 whitespace-nowrap">
                                    <x-badge :variant="$b->status_booking->value">{{ $b->status_booking->value }}</x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$bookingHariIni" :show-per-page="false" class="mt-4" />
        @endif
    </x-glass-card>
@endsection
