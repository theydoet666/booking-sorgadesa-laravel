<div
    x-data="bookingModal({
        courts: @js($lapanganAktif->map(fn ($l) => [
            'id' => $l->id,
            'nama' => $l->nama_lapangan,
            'harga_per_jam' => (int) round((float) $l->harga_per_jam),
        ])->values()),
        jamBuka: @js(substr($settings['jam_buka'], 0, 5)),
        jamTutup: @js(substr($settings['jam_tutup'], 0, 5)),
        todayWita: @js($todayWita),
        maxDateWita: @js($maxDateWita),
        postUrl: @js(route('booking.store')),
        csrfToken: @js(csrf_token()),
    })"
    x-on:open-booking.window="openWith($event.detail)"
    x-on:keydown.escape.window="close()"
    x-show="isOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
>
    <div x-show="isOpen" x-transition.opacity @click="close()" class="fixed inset-0 bg-black/70"></div>

    <div
        x-show="isOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        class="relative z-10 max-h-[94vh] w-full max-w-xl overflow-y-auto border-[3px] border-[var(--nb-ink)] bg-[var(--nb-paper)] p-5 shadow-[10px_10px_0_var(--nb-ink)] sm:p-7"
    >
        <div class="mx-auto mb-3 h-1.5 w-12 bg-[var(--nb-ink)] sm:hidden"></div>

        <!-- Stepper Header + Form -->
        <div x-show="!successData" class="space-y-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="nb-badge nb-badge--danger">Reservasi Lapangan</span>
                    <h3 class="mt-3 text-xl uppercase sm:text-2xl">Formulir Pemesanan</h3>
                </div>
                <button type="button" @click="close()" class="nb-icon-btn shrink-0" aria-label="Tutup">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <!-- 2-Step Progress Stepper -->
            <div class="grid grid-cols-2 gap-2 text-xs">
                <button type="button" @click="step = 1" :class="step === 1 ? 'bg-[var(--nb-ink)] text-[var(--nb-paper)]' : 'bg-white text-[var(--nb-ink)]'" class="nb-btn justify-start!">
                    <span class="font-mono">01</span>
                    <span>Jadwal &amp; Data</span>
                </button>
                <button type="button" @click="goToStep2()" :class="step === 2 ? 'bg-[var(--nb-ink)] text-[var(--nb-paper)]' : 'bg-white text-[var(--nb-ink)]'" class="nb-btn justify-start!">
                    <span class="font-mono">02</span>
                    <span>Pembayaran</span>
                </button>
            </div>

            <div x-show="errorMsg" x-cloak data-booking-error class="nb-alert text-sm" x-text="errorMsg"></div>

            <form @submit.prevent="submit()" novalidate class="space-y-4">
                <!-- Step 1: Jadwal & Data Pemesan -->
                <div x-show="step === 1" class="space-y-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="nb-label">Lapangan</label>
                            <select x-model="form.lapangan_id" data-booking-field="lapangan_id" required class="nb-select">
                                <template x-for="c in courts" :key="c.id">
                                    <option :value="c.id" x-text="c.nama + ' (' + formatRp(c.harga_per_jam) + '/jam)'"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="nb-label">Tanggal</label>
                            <input type="date" x-model="form.tanggal" data-booking-field="tanggal" :min="todayWita" :max="maxDateWita || null" required class="nb-input font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-3 sm:grid-cols-3">
                        <div>
                            <label class="nb-label">Jam Mulai</label>
                            <select x-model="form.jam_mulai" data-booking-field="jam_mulai" @change="syncEndTime()" required class="nb-select font-mono">
                                <template x-for="t in startTimeOptions" :key="t">
                                    <option :value="t" x-text="t"></option>
                                </template>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="nb-label">Jam Selesai</label>
                            <div class="flex max-h-24 flex-wrap gap-1.5 overflow-y-auto">
                                <template x-for="opt in endTimePillOptions" :key="opt.time">
                                    <button
                                        type="button"
                                        @click="form.jam_selesai = opt.time"
                                        :class="form.jam_selesai === opt.time ? 'nb-chip--active' : ''"
                                        class="nb-chip"
                                        x-text="opt.label"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="nb-label">Nama Lengkap</label>
                            <input type="text" x-model="form.nama_pemesan" data-booking-field="nama_pemesan" minlength="2" maxlength="100" required placeholder="Nama Anda" class="nb-input">
                        </div>
                        <div>
                            <label class="nb-label">No. WhatsApp</label>
                            <input type="tel" x-model="form.no_hp" data-booking-field="no_hp" pattern="[0-9+]{9,15}" required placeholder="081234567890" class="nb-input font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="nb-label">Catatan (Opsional)</label>
                        <input type="text" x-model="form.catatan" maxlength="500" placeholder="Misal: sewa raket 2" class="nb-input">
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-[3px] border-[var(--nb-ink)] bg-white p-4 shadow-[4px_4px_0_var(--nb-ink)]">
                        <div>
                            <p class="font-mono text-[10px] font-bold uppercase tracking-[0.12em]">Estimasi Biaya (<span x-text="durationText"></span>)</p>
                            <p class="mt-1 font-mono text-xl font-bold" x-text="formatRp(liveTotal)"></p>
                        </div>
                        <button type="button" @click="goToStep2()" class="nb-btn nb-btn--lime">
                            Lanjut ke Pembayaran &rarr;
                        </button>
                    </div>
                </div>

                <!-- Step 2: Pembayaran & Submit -->
                <div x-show="step === 2" x-cloak class="space-y-4">
                    <div class="flex items-center justify-between gap-3 border-[3px] border-[var(--nb-ink)] bg-[var(--nb-ink)] p-4 text-[var(--nb-paper)]">
                        <div>
                            <p class="font-mono text-[10px] font-bold uppercase tracking-[0.12em]" x-text="selectedCourtName + ' · ' + form.tanggal"></p>
                            <p class="mt-1 font-mono text-sm font-bold text-[var(--nb-lime)]" x-text="form.jam_mulai + ' - ' + form.jam_selesai + ' (' + durationText + ')'"></p>
                        </div>
                        <p class="font-mono text-xl font-bold text-[var(--nb-lime)]" x-text="formatRp(liveTotal)"></p>
                    </div>

                    <div class="border-[3px] border-[var(--nb-ink)] bg-white p-4">
                        <div class="mb-3 grid grid-cols-2 gap-1 border-2 border-[var(--nb-ink)] p-1">
                            <button type="button" @click="payTab = 'transfer'" :class="payTab === 'transfer' ? 'bg-[var(--nb-ink)] text-[var(--nb-paper)]' : 'bg-white text-[var(--nb-ink)]'" class="py-2 font-mono text-[11px] font-bold uppercase tracking-[0.08em] transition">
                                Transfer Bank
                            </button>
                            <button type="button" @click="payTab = 'qris'" :class="payTab === 'qris' ? 'bg-[var(--nb-ink)] text-[var(--nb-paper)]' : 'bg-white text-[var(--nb-ink)]'" class="py-2 font-mono text-[11px] font-bold uppercase tracking-[0.08em] transition">
                                QRIS
                            </button>
                        </div>

                        <div x-show="payTab === 'transfer'" class="space-y-2 text-xs font-medium">
                            <div class="flex items-center justify-between gap-2">
                                <span>Bank</span>
                                <span class="font-bold">{{ $settings['nama_bank'] }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-t-2 border-[var(--nb-ink)] pt-2">
                                <span>No. Rekening</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold">{{ $settings['nomor_rekening'] }}</span>
                                    <button type="button" @click="copyRekening(@js($settings['nomor_rekening']))" class="border-2 border-[var(--nb-ink)] bg-[var(--nb-lime)] px-2 py-0.5 font-mono text-[10px] font-bold uppercase transition hover:bg-[var(--nb-pink)]">
                                        <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-t-2 border-[var(--nb-ink)] pt-2">
                                <span>Atas Nama</span>
                                <span class="font-bold">{{ $settings['atas_nama_rekening'] }}</span>
                            </div>
                        </div>

                        <div x-show="payTab === 'qris'" class="space-y-2 text-center text-xs">
                            @if (!empty($settings['qris_image_url']))
                                <img src="{{ $settings['qris_image_url'] }}" alt="QRIS {{ $settings['qris_merchant_name'] }}" class="mx-auto max-h-48 border-[3px] border-[var(--nb-ink)]">
                                <a href="{{ $settings['qris_image_url'] }}" download="QRIS-Sorga-Desa-Belega.png" class="nb-btn nb-btn--ink nb-btn--sm">
                                    <i data-lucide="download" class="h-3.5 w-3.5"></i>
                                    <span>Unduh QRIS</span>
                                </a>
                            @else
                                <div class="border-[3px] border-dashed border-[var(--nb-ink)] px-4 py-6 font-medium">
                                    Gambar QRIS belum diunggah oleh pengelola.
                                </div>
                            @endif
                            <p class="font-bold">{{ $settings['qris_merchant_name'] }}</p>
                            @if (!empty($settings['qris_nmid']))
                                <p class="font-mono text-[11px]">NMID: {{ $settings['qris_nmid'] }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-1">
                        <button type="button" @click="step = 1" class="nb-btn nb-btn--ghost">&larr; Kembali</button>
                        <button
                            type="submit"
                            :disabled="submitting || cooldown > 0"
                            class="nb-btn nb-btn--lime flex-1 py-3!"
                        >
                            <span x-show="!submitting && cooldown === 0">Ajukan Booking Sekarang</span>
                            <span x-show="submitting" x-cloak>Memproses...</span>
                            <span x-show="!submitting && cooldown > 0" x-cloak x-text="'Tunggu ' + cooldown + ' dtk'"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Success Screen -->
        <div x-show="successData" x-cloak class="space-y-4 py-2 text-center">
            <div class="flex justify-center">
                <span class="nb-stamp text-xl">Booking Diterima</span>
            </div>
            <div>
                <h3 class="mt-4 text-2xl uppercase">Slot Anda Ditahan!</h3>
                <p class="mt-2 text-sm font-medium">Status <strong>Pending</strong>, ditahan maksimal 2 jam. Segera konfirmasi via WhatsApp.</p>
            </div>

            <div class="space-y-2 border-[3px] border-[var(--nb-ink)] bg-white p-4 text-left text-sm shadow-[4px_4px_0_var(--nb-ink)]">
                <div class="flex justify-between gap-3 border-b-2 border-[var(--nb-ink)] pb-2">
                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.12em]">ID Booking</span>
                    <span class="font-mono font-bold" x-text="successData?.kode_booking"></span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.12em]">Lapangan</span>
                    <span class="font-bold" x-text="successData?.lapangan"></span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.12em]">Jadwal</span>
                    <span class="text-right font-mono text-xs" x-text="successData ? (successData.tanggal + ' | ' + successData.jam_mulai + ' - ' + successData.jam_selesai) : ''"></span>
                </div>
                <div class="flex justify-between gap-3 border-t-2 border-[var(--nb-ink)] pt-2">
                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.12em]">Total Biaya</span>
                    <span class="font-mono font-bold" x-text="formatRp(successData?.total_harga || 0)"></span>
                </div>
            </div>

            <div class="flex flex-col gap-2.5 pt-2 sm:flex-row">
                <a
                    :href="successData?.wa_link"
                    target="_blank"
                    rel="noopener noreferrer"
                    @click="waConfirmed = true"
                    class="nb-btn nb-btn--green flex-1 py-3!"
                >
                    <i data-lucide="message-circle" class="h-4 w-4"></i>
                    <span>Konfirmasi via WhatsApp</span>
                </a>
                <a
                    x-show="successData?.struk_url"
                    :href="waConfirmed ? successData?.struk_url : null"
                    :tabindex="waConfirmed ? null : -1"
                    :aria-disabled="!waConfirmed"
                    :class="!waConfirmed && 'pointer-events-none cursor-not-allowed opacity-40'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="nb-btn nb-btn--ghost"
                >
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    <span>Cetak Bukti</span>
                </a>
                <button
                    type="button"
                    @click="close()"
                    :disabled="!waConfirmed"
                    class="nb-btn nb-btn--ghost"
                >
                    Selesai
                </button>
            </div>

            <p x-show="!waConfirmed" class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--nb-ink)]/70">
                Klik <span class="underline">Konfirmasi via WhatsApp</span> dulu untuk membuka Cetak Bukti &amp; Selesai.
            </p>
        </div>
    </div>
</div>
