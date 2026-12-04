@extends('layouts.admin')

@section('title', 'Laporan Keuangan')

@section('content')
    <div class="space-y-5">
        <!-- Filter & Export Bar -->
        <x-glass-card>
            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Tanggal Mulai</label>
                        <input type="date" name="mulai" value="{{ $summary->mulai }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono focus:border-court-green focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Tanggal Akhir</label>
                        <input type="date" name="akhir" value="{{ $summary->akhir }}" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono focus:border-court-green focus:outline-none">
                    </div>
                    <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-xs font-semibold text-shuttle-cream hover:bg-court-green/90 transition">
                        Tampilkan
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('admin.reports.pdf', ['mulai' => $summary->mulai, 'akhir' => $summary->akhir]) }}"
                        class="rounded-xl bg-status-danger px-4 py-2 text-xs font-semibold text-white hover:opacity-90 transition inline-flex items-center gap-1.5"
                    >
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                        <span>Ekspor PDF</span>
                    </a>
                    <a
                        href="{{ route('admin.reports.csv', ['mulai' => $summary->mulai, 'akhir' => $summary->akhir]) }}"
                        class="rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white hover:opacity-90 transition inline-flex items-center gap-1.5"
                    >
                        <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                        <span>Ekspor CSV</span>
                    </a>
                </div>
            </form>
        </x-glass-card>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <x-glass-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/65">Omset Sewa Lapangan</p>
                <p class="mt-2 font-mono text-2xl font-bold text-court-green"><x-currency :amount="$summary->omsetSewa" /></p>
                <p class="mt-1 text-xs text-net-charcoal/60">Total jam terpakai: <span class="font-mono font-semibold">{{ $summary->totalJamTerpakai }} jam</span></p>
            </x-glass-card>

            <x-glass-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/65">Omset POS &amp; Laba Kotor</p>
                <p class="mt-2 font-mono text-2xl font-bold text-court-green"><x-currency :amount="$summary->omsetPos" /></p>
                <p class="mt-1 text-xs text-net-charcoal/60">Estimasi laba kotor: <span class="font-mono font-semibold text-court-green"><x-currency :amount="$summary->labaKotorPos" /></span></p>
            </x-glass-card>

            <x-glass-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/65">Total Omset &amp; Okupansi</p>
                <p class="mt-2 font-mono text-2xl font-bold text-court-green"><x-currency :amount="$summary->totalOmset" /></p>
                <p class="mt-1 text-xs text-net-charcoal/60">Okupansi keseluruhan: <span class="font-mono font-semibold">{{ $summary->okupansiKeseluruhan }}%</span> ({{ $summary->totalHari }} hari)</p>
            </x-glass-card>
        </div>

        <!-- Optional P2: Terbayar vs Piutang -->
        <x-glass-card>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="flex items-center justify-between rounded-xl bg-smash-lime/25 px-4 py-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-court-green">Sewa Sudah Terbayar</span>
                    <span class="font-mono text-base font-bold text-court-green"><x-currency :amount="$summary->totalTerbayar" /></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-status-pending/15 px-4 py-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#9A5B0B]">Piutang Sewa (Belum Lunas)</span>
                    <span class="font-mono text-base font-bold text-[#9A5B0B]"><x-currency :amount="$summary->totalPiutang" /></span>
                </div>
            </div>
        </x-glass-card>

        <!-- Kinerja per Lapangan -->
        <x-glass-card>
            <h2 class="font-serif text-lg font-bold text-court-green pb-3 mb-3 border-b border-chalk-line">Kinerja per Lapangan</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                            <th class="py-2.5 pr-4">Lapangan</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5 pr-4">Total Booking</th>
                            <th class="py-2.5 pr-4">Total Jam</th>
                            <th class="py-2.5 pr-4">Omset</th>
                            <th class="py-2.5 text-right">Okupansi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-chalk-line/70">
                        @foreach ($summary->kinerjaLapangan as $lap)
                            <tr>
                                <td class="py-3 pr-4 font-semibold">{{ $lap['nama_lapangan'] }} <span class="font-mono text-xs text-rattan-gold">({{ $lap['kode_lapangan'] }})</span></td>
                                <td class="py-3 pr-4"><x-badge :variant="$lap['status']">{{ $lap['status'] }}</x-badge></td>
                                <td class="py-3 pr-4 font-mono">{{ $lap['total_booking'] }}</td>
                                <td class="py-3 pr-4 font-mono">{{ $lap['total_jam'] }} jam</td>
                                <td class="py-3 pr-4"><x-currency :amount="$lap['omset']" /></td>
                                <td class="py-3 text-right font-mono font-semibold text-court-green">{{ $lap['okupansi'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-glass-card>

        <!-- Penjualan POS per Kategori -->
        <x-glass-card>
            <h2 class="font-serif text-lg font-bold text-court-green pb-3 mb-3 border-b border-chalk-line">Penjualan POS per Kategori</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                            <th class="py-2.5 pr-4">Kategori</th>
                            <th class="py-2.5 pr-4">Qty Terjual</th>
                            <th class="py-2.5 pr-4">Omset</th>
                            <th class="py-2.5 text-right">Estimasi Laba</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-chalk-line/70">
                        @foreach ($kategoriPaginator as $kat)
                            <tr>
                                <td class="py-3 pr-4 font-semibold">{{ $kat['kategori'] }}</td>
                                <td class="py-3 pr-4 font-mono">{{ $kat['qty'] }}</td>
                                <td class="py-3 pr-4"><x-currency :amount="$kat['omset']" /></td>
                                <td class="py-3 text-right font-semibold text-court-green"><x-currency :amount="$kat['laba']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$kategoriPaginator" :show-per-page="false" class="mt-3" />
        </x-glass-card>
    </div>
@endsection
