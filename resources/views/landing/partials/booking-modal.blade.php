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
    class="fixed inset-0 z-50 flex items-end sm:items-stretch sm:justify-end"
    role="dialog"
    aria-modal="true"
>
    <div x-show="isOpen" x-transition.opacity @click="close()" class="fixed inset-0 bg-net-charcoal/60 backdrop-blur-xs"></div>

    <div
        x-show="isOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:translate-x-full"
        x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
        x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-0 sm:translate-x-full"
        class="relative z-10 w-full sm:w-[460px] max-h-[92vh] sm:max-h-full h-auto sm:h-full overflow-y-auto rounded-t-3xl sm:rounded-none sm:rounded-l-3xl bg-shuttle-cream border-l border-chalk-line shadow-2xl p-5 sm:p-6"
    >
        <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-status-inactive/60 sm:hidden"></div>

        <!-- Form View -->
        <div x-show="!successData" class="space-y-4">
            <div class="flex items-center justify-between gap-3 pb-3 border-b border-chalk-line">
                <div>
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-rattan-gold">Checkout Cepat</span>
                    <h3 class="font-serif text-xl font-bold text-court-green">Booking Lapangan</h3>
                </div>
                <button type="button" @click="close()" class="rounded-xl p-1.5 text-net-charcoal/70 hover:bg-chalk-line" aria-label="Tutup">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div x-show="errorMsg" x-cloak class="rounded-xl border border-status-danger/30 bg-status-danger/10 px-4 py-3 text-sm text-status-danger" x-text="errorMsg"></div>

            <form @submit.prevent="submit()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Lapangan</label>
                        <select x-model="form.lapangan_id" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2.5 text-sm focus:border-court-green focus:outline-none">
                            <template x-for="c in courts" :key="c.id">
                                <option :value="c.id" x-text="c.nama + ' (' + formatRp(c.harga_per_jam) + '/jam)'"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Tanggal</label>
                        <input type="date" x-model="form.tanggal" :min="todayWita" :max="maxDateWita || null" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2.5 text-sm font-mono focus:border-court-green focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Mulai</label>
                    <select x-model="form.jam_mulai" @change="syncEndTime()" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2.5 text-sm font-mono focus:border-court-green focus:outline-none">
                        <template x-for="t in startTimeOptions" :key="t">
                            <option :value="t" x-text="t"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1.5">Durasi / Jam Selesai</label>
                    <div class="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto p-1">
                        <template x-for="opt in endTimePillOptions" :key="opt.time">
                            <button
                                type="button"
                                @click="form.jam_selesai = opt.time"
                                :class="form.jam_selesai === opt.time
                                    ? 'bg-court-green text-shuttle-cream border-court-green shadow-xs'
                                    : 'bg-white text-net-charcoal border-chalk-line hover:border-court-green/50'"
                                class="rounded-full border px-3 py-1.5 text-xs font-mono font-semibold transition"
                                x-text="opt.label"
                            ></button>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Lengkap</label>
                        <input type="text" x-model="form.nama_pemesan" minlength="2" maxlength="100" required placeholder="Nama Anda" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2.5 text-sm focus:border-court-green focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">No. WhatsApp</label>
                        <input type="tel" x-model="form.no_hp" pattern="[0-9+]{9,15}" required placeholder="081234567890" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2.5 text-sm font-mono focus:border-court-green focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Catatan (Opsional)</label>
                    <input type="text" x-model="form.catatan" maxlength="500" placeholder="Misal: sewa raket 2, butuh kok" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2.5 text-sm focus:border-court-green focus:outline-none">
                </div>

                <!-- Struk Digital Breakdown -->
                <div class="rounded-2xl bg-court-green text-shuttle-cream p-4 space-y-2 text-xs">
                    <div class="flex justify-between text-shuttle-cream/80">
                        <span x-text="selectedCourtName + ' (' + formatRp(selectedCourtPrice) + '/jam)'"></span>
                        <span class="font-mono" x-text="'× ' + durationText"></span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-white/15">
                        <span class="font-semibold text-sm">Total Bayar</span>
                        <span class="font-mono text-xl font-bold text-smash-lime" x-text="formatRp(liveTotal)"></span>
                    </div>
                </div>

                <!-- Payment Tabs -->
                <div class="rounded-2xl border border-chalk-line bg-white/85 p-4">
                    <div class="flex gap-1.5 rounded-xl bg-chalk-line/70 p-1 mb-3">
                        <button type="button" @click="payTab = 'transfer'" :class="payTab === 'transfer' ? 'bg-court-green text-shuttle-cream shadow-xs' : 'text-net-charcoal'" class="flex-1 rounded-lg py-2 text-xs font-semibold transition">
                            Transfer Bank
                        </button>
                        <button type="button" @click="payTab = 'qris'" :class="payTab === 'qris' ? 'bg-court-green text-shuttle-cream shadow-xs' : 'text-net-charcoal'" class="flex-1 rounded-lg py-2 text-xs font-semibold transition">
                            QRIS
                        </button>
                    </div>

                    <div x-show="payTab === 'transfer'" class="space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-net-charcoal/70">Bank</span>
                            <span class="font-semibold">{{ $settings['nama_bank'] }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-net-charcoal/70">No. Rekening</span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-court-green">{{ $settings['nomor_rekening'] }}</span>
                                <button type="button" @click="copyRekening(@js($settings['nomor_rekening']))" class="rounded-lg bg-chalk-line px-2.5 py-1 text-[11px] font-semibold hover:bg-smash-lime/50 transition">
                                    <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-net-charcoal/70">Atas Nama</span>
                            <span class="font-semibold">{{ $settings['atas_nama_rekening'] }}</span>
                        </div>
                    </div>

                    <div x-show="payTab === 'qris'" class="text-center space-y-2 text-xs">
                        @if (!empty($settings['qris_image_url']))
                            <img src="{{ $settings['qris_image_url'] }}" alt="QRIS {{ $settings['qris_merchant_name'] }}" class="mx-auto max-h-48 rounded-xl border border-chalk-line">
                            <a href="{{ $settings['qris_image_url'] }}" download="QRIS-Sorga-Desa-Belega.png" class="inline-flex items-center gap-1.5 rounded-xl bg-court-green px-3 py-1.5 text-xs font-semibold text-shuttle-cream hover:bg-court-green/90">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>Unduh QRIS</span>
                            </a>
                        @else
                            <div class="py-6 rounded-xl border border-dashed border-chalk-line text-net-charcoal/60">
                                Gambar QRIS belum diunggah oleh pengelola.
                            </div>
                        @endif
                        <p class="font-semibold text-court-green">{{ $settings['qris_merchant_name'] }}</p>
                        @if (!empty($settings['qris_nmid']))
                            <p class="font-mono text-[11px] text-net-charcoal/70">NMID: {{ $settings['qris_nmid'] }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <button type="button" @click="close()" class="rounded-xl border border-chalk-line px-4 py-2.5 text-sm font-medium hover:bg-chalk-line">Batal</button>
                    <button
                        type="submit"
                        :disabled="submitting || cooldown > 0"
                        class="flex-1 rounded-xl bg-court-green px-5 py-3 text-sm font-semibold text-shuttle-cream hover:bg-court-green/90 disabled:opacity-60 transition shadow-sm"
                    >
                        <span x-show="!submitting && cooldown === 0">Ajukan Booking Sekarang</span>
                        <span x-show="submitting" x-cloak>Memproses...</span>
                        <span x-show="!submitting && cooldown > 0" x-cloak x-text="'Tunggu ' + cooldown + ' dtk'"></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Success Screen -->
        <div x-show="successData" x-cloak class="text-center space-y-4 py-6">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-smash-lime/40 text-court-green">
                <i data-lucide="check-circle-2" class="w-8 h-8"></i>
            </div>
            <div>
                <h3 class="font-serif text-2xl font-bold text-court-green">Booking Berhasil Diajukan!</h3>
                <p class="mt-1 text-sm text-net-charcoal/75">Slot Anda berstatus <strong>Pending</strong> dan ditahan maksimal 2 jam.</p>
            </div>

            <div class="rounded-2xl border border-dashed border-rattan-gold/60 bg-white p-4 text-left text-sm space-y-2.5">
                <div class="flex justify-between items-center pb-2 border-b border-chalk-line">
                    <span class="text-xs uppercase tracking-wider text-net-charcoal/60">ID Booking</span>
                    <span class="font-mono text-base font-bold text-court-green" x-text="successData?.kode_booking"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-net-charcoal/70">Lapangan</span>
                    <span class="font-semibold" x-text="successData?.lapangan"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-net-charcoal/70">Jadwal</span>
                    <span class="font-mono" x-text="successData ? (successData.tanggal + ' | ' + successData.jam_mulai + ' - ' + successData.jam_selesai) : ''"></span>
                </div>
                <div class="flex justify-between pt-2 border-t border-chalk-line">
                    <span class="font-semibold">Total Biaya</span>
                    <span class="font-mono font-bold text-court-green" x-text="formatRp(successData?.total_harga || 0)"></span>
                </div>
            </div>

            <div class="flex flex-col gap-2.5 pt-2">
                <a
                    :href="successData?.wa_link"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="w-full rounded-xl bg-[#25D366] px-5 py-3 text-sm font-semibold text-white hover:opacity-90 transition inline-flex items-center justify-center gap-2 shadow-sm"
                >
                    <i data-lucide="message-circle" class="w-4 h-4"></i>
                    <span>Konfirmasi via WhatsApp</span>
                </a>
                <button type="button" @click="close()" class="w-full rounded-xl border border-chalk-line px-4 py-3 text-sm font-medium hover:bg-chalk-line">
                    Selesai
                </button>
            </div>
        </div>
    </div>
</div>
