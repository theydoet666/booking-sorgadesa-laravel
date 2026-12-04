<section id="jadwal" class="py-6 sm:py-10 scroll-mt-20" x-data="scoreboardGrid({
    initialDate: @js($todayWita),
    jamBuka: @js(substr($settings['jam_buka'], 0, 5)),
    jamTutup: @js(substr($settings['jam_tutup'], 0, 5)),
    apiUrl: @js(route('api.jadwal'))
})">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3 mb-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-court-green/10 px-3 py-1 text-[11px] font-semibold tracking-wider text-court-green uppercase">
                    <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i>
                    {{ $settings['schedule_badge'] }}
                </span>
                <h2 class="mt-1.5 font-serif text-2xl sm:text-3xl font-bold text-court-green">{{ $settings['schedule_title'] }}</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="shiftDate(-1)" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold text-net-charcoal hover:bg-chalk-line transition flex items-center gap-1 shadow-xs">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    <span>Kemarin</span>
                </button>
                <input
                    type="date"
                    x-model="selectedDate"
                    @change="fetchSchedule()"
                    min="{{ $todayWita }}"
                    @if ($maxDateWita !== '') max="{{ $maxDateWita }}" @endif
                    class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-mono text-net-charcoal focus:border-court-green focus:outline-none shadow-xs"
                    aria-label="Pilih tanggal jadwal"
                >
                <button type="button" @click="shiftDate(1)" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold text-net-charcoal hover:bg-chalk-line transition flex items-center gap-1 shadow-xs">
                    <span>Besok</span>
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </button>
                <button type="button" @click="fetchSchedule()" class="rounded-xl bg-court-green/10 px-3 py-2 text-xs font-semibold text-court-green hover:bg-court-green/20 transition flex items-center gap-1" title="Segarkan jadwal">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="{ 'animate-spin': loading }"></i>
                    <span class="hidden sm:inline">Segarkan</span>
                </button>
            </div>
        </div>

        <!-- Baris Quick Date Chips + Filter Sesi Waktu -->
        <div class="mb-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                <template x-for="chip in quickDates" :key="chip.ymd">
                    <button
                        type="button"
                        @click="selectDate(chip.ymd)"
                        :class="selectedDate === chip.ymd
                            ? 'bg-court-green text-shuttle-cream border-court-green shadow-xs'
                            : 'bg-white text-net-charcoal border-chalk-line hover:border-court-green/50'"
                        class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition"
                        x-text="chip.label"
                    ></button>
                </template>
            </div>

            <div class="inline-flex items-center gap-1 rounded-xl border border-chalk-line bg-white p-1 self-start">
                <template x-for="p in [
                    { id: 'all', label: 'Semua Jam' },
                    { id: 'pagi', label: 'Pagi 08–12' },
                    { id: 'siang', label: 'Siang 12–17' },
                    { id: 'malam', label: 'Malam 17–22' }
                ]" :key="p.id">
                    <button
                        type="button"
                        @click="timeFilter = p.id"
                        :class="timeFilter === p.id ? 'bg-rattan-gold text-white shadow-xs' : 'text-net-charcoal/80 hover:bg-chalk-line/70'"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition whitespace-nowrap"
                        x-text="p.label"
                    ></button>
                </template>
            </div>
        </div>

        <x-glass-card padding="p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 mb-3 border-b border-chalk-line">
                <div>
                    <p class="text-[11px] uppercase tracking-widest text-rattan-gold font-semibold">Matchday Scoreboard</p>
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

            <div class="overflow-x-auto max-h-[500px] overflow-y-auto -mx-2 px-2">
                <table class="w-full min-w-[560px] border-separate border-spacing-1.5 text-xs">
                    <thead class="sticky top-0 z-10 bg-shuttle-cream/95 backdrop-blur-xs">
                        <tr>
                            <th class="w-20 rounded-xl bg-chalk-line px-2.5 py-2.5 text-left font-mono font-semibold text-net-charcoal">Jam</th>
                            <template x-for="lap in courts" :key="lap.id">
                                <th class="rounded-xl bg-court-green px-3 py-2.5 text-center font-semibold text-shuttle-cream shadow-xs">
                                    <div class="text-sm font-serif" x-text="lap.nama"></div>
                                    <div class="mt-0.5 flex items-center justify-center gap-2 text-[10px] font-mono">
                                        <span class="text-smash-lime" x-text="formatRp(lap.harga_per_jam) + '/jam'"></span>
                                        <span class="rounded-full bg-white/15 px-2 py-0.5 text-shuttle-cream" x-text="availableCount(lap.id) + ' slot'"></span>
                                    </div>
                                </th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="slot in filteredSlots" :key="slot">
                            <tr>
                                <td class="rounded-xl bg-chalk-line/70 px-2.5 py-2 font-mono font-semibold text-net-charcoal whitespace-nowrap" x-text="slot"></td>
                                <template x-for="lap in courts" :key="lap.id + '-' + slot">
                                    <td class="p-0">
                                        <template x-if="cellStatus(lap.id, slot) === 'Tersedia'">
                                            <button
                                                type="button"
                                                @click="openBooking(lap.id, slot)"
                                                class="group w-full h-9 rounded-xl border border-court-green/25 bg-white hover:bg-smash-lime/40 hover:border-court-green text-court-green font-medium transition flex items-center justify-center gap-1"
                                            >
                                                <span class="opacity-0 group-hover:opacity-100 transition font-bold text-sm">+</span>
                                                <span class="group-hover:hidden text-[11px] font-mono text-court-green/75">Kosong</span>
                                                <span class="hidden group-hover:inline text-[11px] font-semibold">Pesan</span>
                                            </button>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Pending'">
                                            <div class="w-full h-9 rounded-xl bg-status-pending/20 border border-status-pending/40 text-[#9A5B0B] font-semibold flex items-center justify-center cursor-not-allowed">
                                                Pending
                                            </div>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Terisi'">
                                            <div class="w-full h-9 rounded-xl bg-status-danger/15 border border-status-danger/30 text-status-danger font-semibold flex items-center justify-center cursor-not-allowed">
                                                Terisi
                                            </div>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Tutup'">
                                            <div class="w-full h-9 rounded-xl bg-status-inactive/30 text-net-charcoal/60 font-medium flex items-center justify-center cursor-not-allowed">
                                                Tutup
                                            </div>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Lewat'">
                                            <div class="w-full h-9 rounded-xl bg-chalk-line/60 text-net-charcoal/35 font-medium flex items-center justify-center cursor-not-allowed">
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
