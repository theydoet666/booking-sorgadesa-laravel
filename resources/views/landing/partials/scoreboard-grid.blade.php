<section id="jadwal" class="scroll-mt-20 border-t-[3px] border-[var(--nb-ink)] py-12 sm:py-16" x-data="scoreboardGrid({
    initialDate: @js($todayWita),
    jamBuka: @js(substr($settings['jam_buka'], 0, 5)),
    jamTutup: @js(substr($settings['jam_tutup'], 0, 5)),
    apiUrl: @js(route('api.jadwal'))
})">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <span class="nb-badge nb-badge--danger">{{ $settings['schedule_badge'] }}</span>
                <h2 class="mt-3 text-3xl uppercase sm:text-5xl">{{ $settings['schedule_title'] }}</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2 lg:flex-nowrap">
                <button type="button" @click="shiftDate(-1)" class="nb-btn nb-btn--ghost nb-btn--sm" aria-label="Hari sebelumnya">
                    <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    <span class="hidden sm:inline">Kemarin</span>
                </button>
                <input
                    type="date"
                    x-model="selectedDate"
                    @change="fetchSchedule()"
                    min="{{ $todayWita }}"
                    @if ($maxDateWita !== '') max="{{ $maxDateWita }}" @endif
                    class="nb-input w-auto! font-mono text-xs"
                    aria-label="Pilih tanggal jadwal"
                >
                <button type="button" @click="shiftDate(1)" class="nb-btn nb-btn--ghost nb-btn--sm" aria-label="Hari berikutnya">
                    <span class="hidden sm:inline">Besok</span>
                    <i data-lucide="chevron-right" class="h-4 w-4"></i>
                </button>
                <button type="button" @click="fetchSchedule()" class="nb-btn nb-btn--blue nb-btn--sm" title="Segarkan jadwal" aria-label="Segarkan jadwal">
                    <i data-lucide="refresh-cw" class="h-3.5 w-3.5" :class="{ 'animate-spin': loading }"></i>
                    <span class="hidden sm:inline">Segarkan</span>
                </button>
            </div>
        </div>

        <div class="mb-5 flex items-center gap-2 overflow-x-auto pb-2">
            <template x-for="chip in quickDates" :key="chip.ymd">
                <button
                    type="button"
                    @click="selectDate(chip.ymd)"
                    :class="selectedDate === chip.ymd ? 'nb-chip--active' : ''"
                    class="nb-chip shrink-0"
                    x-text="chip.label"
                ></button>
            </template>
        </div>

        <div class="nb-scoreboard">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b-[3px] border-[var(--nb-ink)] pb-4">
                <h3 class="nb-display text-lg uppercase sm:text-xl" x-text="formattedDateTitle"></h3>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="nb-badge nb-badge--success">Tersedia</span>
                    <span class="nb-badge nb-badge--pending">Pending</span>
                    <span class="nb-badge nb-badge--danger">Terisi</span>
                    <span class="nb-badge nb-badge--muted">Tutup / Lewat</span>
                </div>
            </div>

            <div x-show="errorMessage" x-cloak class="nb-alert mb-4" x-text="errorMessage"></div>

            <p class="mb-2 text-right font-mono text-[10px] font-bold uppercase tracking-[0.12em] md:hidden" aria-hidden="true">Geser tabel &rarr;</p>

            <div class="nb-scroll -mx-1 max-h-[540px] overflow-x-auto overflow-y-auto px-1">
                <table class="w-full min-w-[600px] text-xs">
                    <thead class="sticky top-0 z-10 bg-white">
                        <tr>
                            <th class="nb-th w-20">Jam</th>
                            <template x-for="lap in courts" :key="lap.id">
                                <th class="nb-th nb-th--court">
                                    <div class="text-sm" x-text="lap.nama"></div>
                                    <div class="mt-0.5 font-mono text-[10px] font-normal" x-text="formatRp(lap.harga_per_jam) + '/jam · ' + availableCount(lap.id) + ' slot'"></div>
                                </th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="slot in slots" :key="slot">
                            <tr>
                                <td class="nb-td--time" x-text="slot"></td>
                                <template x-for="lap in courts" :key="lap.id + '-' + slot">
                                    <td class="p-0">
                                        <template x-if="cellStatus(lap.id, slot) === 'Tersedia'">
                                            <button
                                                type="button"
                                                @click="openBooking(lap.id, slot)"
                                                :aria-label="'Pesan ' + lap.nama + ' pukul ' + slot"
                                                class="nb-cell"
                                            >
                                                <span class="nb-cell__price" x-text="formatShortRp(lap.harga_per_jam)"></span>
                                                <span class="nb-cell__cta">+ Pesan</span>
                                            </button>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Pending'">
                                            <div class="nb-cell nb-cell--pending">Pending</div>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Terisi'">
                                            <div class="nb-cell nb-cell--occupied">Terisi</div>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Tutup'">
                                            <div class="nb-cell nb-cell--closed">Tutup</div>
                                        </template>
                                        <template x-if="cellStatus(lap.id, slot) === 'Lewat'">
                                            <div class="nb-cell nb-cell--past">Lewat</div>
                                        </template>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
