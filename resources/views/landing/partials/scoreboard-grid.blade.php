<section id="jadwal" class="py-12 sm:py-16 scroll-mt-20" x-data="scoreboardGrid({
    initialDate: @js($todayWita),
    jamBuka: @js(substr($settings['jam_buka'], 0, 5)),
    jamTutup: @js(substr($settings['jam_tutup'], 0, 5)),
    apiUrl: @js(route('api.jadwal'))
})">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-6">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-court-green/10 px-3 py-1 text-xs font-semibold tracking-wider text-court-green uppercase">
                    <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i>
                    {{ $settings['schedule_badge'] }}
                </span>
                <h2 class="mt-2 font-serif text-2xl sm:text-3xl font-bold text-court-green">{{ $settings['schedule_title'] }}</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="shiftDate(-1)" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold text-net-charcoal hover:bg-chalk-line transition flex items-center gap-1">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    <span>Kemarin</span>
                </button>
                <input
                    type="date"
                    x-model="selectedDate"
                    @change="fetchSchedule()"
                    min="{{ $todayWita }}"
                    @if ($maxDateWita !== '') max="{{ $maxDateWita }}" @endif
                    class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-mono text-net-charcoal focus:border-court-green focus:outline-none"
                    aria-label="Pilih tanggal jadwal"
                >
                <button type="button" @click="shiftDate(1)" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold text-net-charcoal hover:bg-chalk-line transition flex items-center gap-1">
                    <span>Besok</span>
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </button>
                <button type="button" @click="fetchSchedule()" class="rounded-xl bg-court-green/10 px-3 py-2 text-xs font-semibold text-court-green hover:bg-court-green/20 transition flex items-center gap-1" title="Segarkan jadwal">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="{ 'animate-spin': loading }"></i>
                    <span class="hidden sm:inline">Segarkan</span>
                </button>
            </div>
        </div>

        <x-glass-card padding="p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-chalk-line">
                <div>
                    <p class="text-xs uppercase tracking-wider text-rattan-gold font-semibold">Jadwal Lapangan</p>
                    <h3 class="font-serif text-lg sm:text-xl font-bold text-court-green" x-text="formattedDateTitle"></h3>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-white border border-court-green/40"></span> Tersedia</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-status-pending"></span> Pending</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-status-danger"></span> Terisi</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-status-inactive"></span> Tutup / Lewat</span>
                </div>
            </div>

            <div x-show="errorMessage" x-cloak class="mb-4 rounded-xl border border-status-danger/30 bg-status-danger/10 px-4 py-3 text-sm text-status-danger" x-text="errorMessage"></div>

            <div class="overflow-x-auto -mx-2 px-2">
                <table class="w-full min-w-[540px] border-separate border-spacing-1.5 text-xs">
                    <thead>
                        <tr>
                            <th class="w-20 rounded-lg bg-chalk-line/80 px-2.5 py-2 text-left font-mono font-semibold text-net-charcoal">Jam</th>
                            <template x-for="lap in courts" :key="lap.id">
                                <th class="rounded-lg bg-court-green px-3 py-2 text-center font-semibold text-shuttle-cream">
                                    <div x-text="lap.nama"></div>
                                    <div class="text-[10px] font-mono text-smash-lime" x-text="formatRp(lap.harga_per_jam) + '/jam'"></div>
                                </th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="slot in slots" :key="slot">
                            <tr>
                                <td class="rounded-lg bg-chalk-line/60 px-2.5 py-2 font-mono font-semibold text-net-charcoal whitespace-nowrap" x-text="slot"></td>
                                <template x-for="lap in courts" :key="lap.id + '-' + slot">
                                    <td class="p-0">
                                        <template x-if="cellStatus(lap.id, slot) === 'Tersedia'">
                                            <button
                                                type="button"
                                                @click="openBooking(lap.id, slot)"
                                                class="group w-full h-9 rounded-lg border border-court-green/25 bg-white hover:bg-smash-lime/30 hover:border-court-green text-court-green font-medium transition flex items-center justify-center gap-1"
                                            >
                                                <span class="opacity-0 group-hover:opacity-100 transition font-bold text-sm">+</span>
                                                <span class="group-hover:hidden text-[11px] text-net-charcoal/50">Kosong</span>
                                                <span class="hidden group-hover:inline text-[11px] font-semibold">Pesan</span>
                                            </button>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Pending'">
                                            <div class="w-full h-9 rounded-lg bg-status-pending/20 border border-status-pending/40 text-[#9A5B0B] font-semibold flex items-center justify-center cursor-not-allowed">
                                                Pending
                                            </div>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Terisi'">
                                            <div class="w-full h-9 rounded-lg bg-status-danger/15 border border-status-danger/30 text-status-danger font-semibold flex items-center justify-center cursor-not-allowed">
                                                Terisi
                                            </div>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Tutup'">
                                            <div class="w-full h-9 rounded-lg bg-status-inactive/30 text-net-charcoal/60 font-medium flex items-center justify-center cursor-not-allowed">
                                                Tutup
                                            </div>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Lewat'">
                                            <div class="w-full h-9 rounded-lg bg-chalk-line/70 text-net-charcoal/40 font-medium flex items-center justify-center cursor-not-allowed">
                                                Lewat
                                            </div>
                                        </template>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </x-glass-card>
    </div>
</section>
