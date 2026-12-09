@extends('layouts.admin')

@section('title', 'Scan Booking')

@push('head')
    @vite(['resources/js/booking-scan.js'])
@endpush

@section('content')
    <div
        x-data="bookingScan({
            lookupUrl: @js(route('admin.bookings.scan.lookup')),
            indexUrl: @js(route('admin.bookings.index')),
        })"
        class="space-y-5"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-net-charcoal/70 max-w-2xl">
                Scan QR pada voucher <strong>Bukti Booking</strong> pelanggan, atau ketik kode booking,
                untuk melihat status dan memproses check-in / pembayaran.
            </p>
            <a
                href="{{ route('admin.bookings.index') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold hover:bg-chalk-line transition"
            >
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Kelola Booking</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-5 items-start">
            <!-- Scanner -->
            <x-glass-card class="lg:col-span-2">
                <div class="pb-3 mb-4 border-b border-chalk-line">
                    <h2 class="font-serif text-lg font-bold text-court-green">Scanner QR</h2>
                    <p class="text-xs text-net-charcoal/70">Arahkan kamera ke QR pada bukti booking.</p>
                </div>

                <div id="qr-reader" class="min-h-[220px] rounded-xl overflow-hidden border border-chalk-line bg-net-charcoal/5"></div>

                <div x-show="cameraError" x-cloak class="mt-3 rounded-xl border border-status-danger/30 bg-status-danger/10 px-3 py-2 text-xs text-status-danger">
                    <p x-text="cameraError"></p>
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="startCamera()"
                        x-show="!cameraActive"
                        class="rounded-xl bg-court-green px-4 py-2 text-xs font-semibold text-shuttle-cream hover:bg-court-green/90 transition inline-flex items-center gap-1.5"
                    >
                        <i data-lucide="camera" class="w-4 h-4"></i>
                        <span>Mulai Kamera</span>
                    </button>
                    <button
                        type="button"
                        @click="stopCamera()"
                        x-show="cameraActive"
                        x-cloak
                        class="rounded-xl bg-status-danger px-4 py-2 text-xs font-semibold text-white hover:bg-status-danger/90 transition inline-flex items-center gap-1.5"
                    >
                        <i data-lucide="camera-off" class="w-4 h-4"></i>
                        <span>Hentikan Kamera</span>
                    </button>
                </div>

                <div class="mt-5 pt-4 border-t border-chalk-line">
                    <p class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/60 mb-2">Atau ketik kode booking</p>
                    <form @submit.prevent="submitManual()" class="flex gap-2">
                        <input
                            type="text"
                            x-model="manualCode"
                            placeholder="Contoh: BK-20261209-ABCD1234"
                            class="flex-1 min-w-0 rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono focus:border-court-green focus:outline-none uppercase"
                        >
                        <button
                            type="submit"
                            :disabled="scanning || manualCode.trim() === ''"
                            class="rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white hover:opacity-90 disabled:opacity-40 transition"
                        >
                            Periksa
                        </button>
                    </form>
                </div>
            </x-glass-card>

            <!-- Result -->
            <x-glass-card class="lg:col-span-3">
                <div class="pb-3 mb-4 border-b border-chalk-line flex items-center justify-between gap-3">
                    <h2 class="font-serif text-lg font-bold text-court-green">Hasil</h2>
                    <button
                        type="button"
                        x-show="result"
                        x-cloak
                        @click="reset()"
                        class="rounded-lg border border-chalk-line bg-white px-2.5 py-1 text-[11px] font-semibold hover:bg-chalk-line transition"
                    >
                        Scan ulang
                    </button>
                </div>

                <div x-show="scanning" x-cloak class="flex items-center justify-center gap-2 py-10 text-sm text-net-charcoal/60">
                    <i data-lucide="loader-circle" class="w-4 h-4 animate-spin"></i>
                    <span>Memeriksa kode…</span>
                </div>

                <div x-show="!result && !scanning && notFound === ''" class="py-4">
                    <x-empty-state icon="qr-code" title="Belum ada hasil" description="Scan QR atau ketik kode booking untuk menampilkan detail." />
                </div>

                <div x-show="!result && !scanning && notFound !== ''" x-cloak class="py-4">
                    <x-empty-state icon="search-x" title="Tidak ditemukan" description="Tidak ada booking dengan kode tersebut.">
                        <p class="mt-2 text-xs text-net-charcoal/60" x-text="notFound"></p>
                    </x-empty-state>
                </div>

                <template x-if="result">
                    <div class="space-y-4">
                        <!-- Identitas -->
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-lg font-bold text-court-green" x-text="result.kode_booking"></p>
                                <p class="text-sm font-semibold" x-text="result.nama_pemesan"></p>
                                <p class="text-xs font-mono text-net-charcoal/65" x-text="result.no_hp"></p>
                            </div>
                            <span :class="badgeClass(result.status_booking)" x-text="result.status_booking"></span>
                        </div>

                        <!-- Detail -->
                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div class="rounded-xl border border-chalk-line bg-white p-3">
                                <dt class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/55">Lapangan</dt>
                                <dd class="font-semibold" x-text="result.lapangan"></dd>
                            </div>
                            <div class="rounded-xl border border-chalk-line bg-white p-3">
                                <dt class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/55">Tanggal</dt>
                                <dd class="font-semibold" x-text="result.tanggal"></dd>
                            </div>
                            <div class="rounded-xl border border-chalk-line bg-white p-3">
                                <dt class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/55">Jam</dt>
                                <dd class="font-mono font-semibold" x-text="result.jam"></dd>
                            </div>
                            <div class="rounded-xl border border-chalk-line bg-white p-3">
                                <dt class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/55">Durasi</dt>
                                <dd class="font-mono font-semibold" x-text="result.durasi"></dd>
                            </div>
                        </dl>

                        <!-- Pembayaran ringkas -->
                        <div class="rounded-xl border border-chalk-line bg-white p-3">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/55">Pembayaran</span>
                                <span :class="badgeClass(result.status_pembayaran)" x-text="result.status_pembayaran"></span>
                            </div>
                            <div class="mt-2 grid grid-cols-3 gap-2 text-center">
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/55">Total</p>
                                    <p class="font-mono text-sm font-bold" x-text="formatRp(result.total)"></p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/55">Dibayar</p>
                                    <p class="font-mono text-sm font-bold text-court-green" x-text="formatRp(result.dibayar)"></p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/55">Sisa</p>
                                    <p class="font-mono text-sm font-bold" :class="result.sisa > 0 ? 'text-status-danger' : 'text-court-green'" x-text="formatRp(result.sisa)"></p>
                                </div>
                            </div>
                            <p class="mt-2 text-xs text-net-charcoal/55">Sumber: <span x-text="result.sumber"></span></p>
                        </div>

                        <div x-show="result.catatan" x-cloak class="rounded-xl border border-chalk-line bg-shuttle-cream px-3 py-2 text-xs text-net-charcoal/80">
                            Catatan: <span x-text="result.catatan"></span>
                        </div>

                        <div x-show="result.terminal" x-cloak class="rounded-xl border border-status-danger/30 bg-status-danger/10 px-3 py-2 text-xs text-status-danger">
                            Booking sudah berakhir (Selesai / Dibatalkan). Tidak ada aksi status yang tersedia.
                        </div>

                        <!-- Aksi status -->
                        <div class="flex flex-wrap gap-2">
                            <form
                                x-show="result.status_booking === 'Pending'"
                                x-cloak
                                method="POST"
                                :action="result.urls.status"
                                class="inline"
                            >
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="Dikonfirmasi">
                                <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-xs font-semibold text-shuttle-cream hover:bg-court-green/90 transition inline-flex items-center gap-1.5">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                    <span>Konfirmasi</span>
                                </button>
                            </form>

                            <form
                                x-show="result.status_booking === 'Dikonfirmasi'"
                                x-cloak
                                method="POST"
                                :action="result.urls.status"
                                class="inline"
                            >
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="Selesai">
                                <button type="submit" class="rounded-xl bg-smash-lime px-4 py-2 text-xs font-semibold text-net-charcoal hover:brightness-95 transition inline-flex items-center gap-1.5">
                                    <i data-lucide="flag" class="w-4 h-4"></i>
                                    <span>Selesai</span>
                                </button>
                            </form>

                            <form
                                x-show="!result.terminal"
                                x-cloak
                                method="POST"
                                :action="result.urls.status"
                                @submit.prevent="confirmAction($el, 'Batalkan Booking?', 'Slot pada jadwal ini akan kembali tersedia.')"
                                class="inline"
                            >
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="Dibatalkan">
                                <button type="submit" class="rounded-xl bg-status-danger/15 px-4 py-2 text-xs font-semibold text-status-danger hover:bg-status-danger/25 transition inline-flex items-center gap-1.5">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                    <span>Batalkan</span>
                                </button>
                            </form>

                            <button
                                type="button"
                                x-show="!result.terminal && result.sisa > 0"
                                x-cloak
                                @click="$dispatch('open-modal', 'scan-pembayaran')"
                                class="rounded-xl border border-court-green/30 bg-white px-4 py-2 text-xs font-semibold text-court-green hover:bg-court-green/10 transition inline-flex items-center gap-1.5"
                            >
                                <i data-lucide="banknote" class="w-4 h-4"></i>
                                <span>Pembayaran</span>
                            </button>
                        </div>

                        <!-- Aksi lain -->
                        <div class="flex flex-wrap gap-2 border-t border-chalk-line pt-3">
                            <a
                                :href="result.urls.struk"
                                target="_blank"
                                class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold hover:bg-chalk-line transition inline-flex items-center gap-1.5"
                            >
                                <i data-lucide="printer" class="w-4 h-4"></i>
                                <span>Cetak Struk</span>
                            </a>
                            <a
                                :href="searchUrl()"
                                class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold hover:bg-chalk-line transition inline-flex items-center gap-1.5"
                            >
                                <i data-lucide="external-link" class="w-4 h-4"></i>
                                <span>Lihat di Kelola Booking</span>
                            </a>
                        </div>
                    </div>
                </template>
            </x-glass-card>
        </div>

        <!-- Modal Pembayaran -->
        <x-modal name="scan-pembayaran" title="Pembayaran Booking">
            <template x-if="result">
                <div class="space-y-4">
                    <p class="font-mono text-xs font-semibold text-rattan-gold" x-text="result.kode_booking"></p>

                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl border border-chalk-line bg-white p-2">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/60">Total</p>
                            <p class="font-mono text-xs font-bold" x-text="formatRp(result.total)"></p>
                        </div>
                        <div class="rounded-xl border border-chalk-line bg-white p-2">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/60">Dibayar</p>
                            <p class="font-mono text-xs font-bold text-court-green" x-text="formatRp(result.dibayar)"></p>
                        </div>
                        <div class="rounded-xl border border-chalk-line bg-white p-2">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/60">Sisa</p>
                            <p class="font-mono text-xs font-bold" :class="result.sisa > 0 ? 'text-status-danger' : 'text-court-green'" x-text="formatRp(result.sisa)"></p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1.5">Riwayat Pembayaran</p>
                        <template x-if="result.pembayaran.length === 0">
                            <p class="rounded-xl border border-dashed border-chalk-line bg-white/50 px-3 py-3 text-center text-xs text-net-charcoal/60">Belum ada pembayaran.</p>
                        </template>
                        <div class="max-h-40 space-y-1.5 overflow-y-auto">
                            <template x-for="p in result.pembayaran" :key="p.id">
                                <div class="flex items-center justify-between gap-2 rounded-xl border border-chalk-line bg-white p-2 text-[11px]">
                                    <div class="min-w-0">
                                        <p class="font-mono font-semibold" x-text="formatRp(p.nominal) + ' · ' + p.metode"></p>
                                        <p class="text-net-charcoal/60" x-text="p.tanggal + (p.catatan ? ' · ' + p.catatan : '')"></p>
                                    </div>
                                    <div class="flex shrink-0 gap-1">
                                        <a :href="p.cetak_url" target="_blank" class="rounded-lg border border-chalk-line bg-white px-2 py-1 font-semibold hover:bg-chalk-line">Cetak</a>
                                        <button type="button" @click="copyLink(p.public_url)" class="rounded-lg border border-court-green/30 bg-white px-2 py-1 font-semibold text-court-green hover:bg-court-green/10">Link</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div x-show="result.terminal" x-cloak class="rounded-xl border border-status-danger/30 bg-status-danger/10 px-3 py-2 text-xs text-status-danger">
                        Booking sudah dibatalkan — pembayaran baru tidak dapat dicatat.
                    </div>

                    <div x-show="!result.terminal && result.sisa <= 0" x-cloak class="rounded-xl border border-court-green/30 bg-court-green/10 px-3 py-2 text-xs text-court-green">
                        Booking sudah lunas. Tidak ada sisa tagihan.
                    </div>

                    <form
                        x-show="!result.terminal && result.sisa > 0"
                        x-cloak
                        method="POST"
                        :action="result.urls.payment_record"
                        class="space-y-3 border-t border-chalk-line pt-3"
                    >
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nominal</label>
                                <input
                                    type="number"
                                    name="nominal"
                                    :value="result.sisa"
                                    min="1"
                                    step="any"
                                    required
                                    class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono focus:border-court-green focus:outline-none"
                                >
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Metode</label>
                                <select name="metode_bayar" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                    @foreach (\App\Enums\MetodeBayar::cases() as $mb)
                                        <option value="{{ $mb->value }}">{{ $mb->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Catatan (Opsional)</label>
                            <input type="text" name="catatan" maxlength="255" placeholder="Misal: DP atau pelunasan" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                        </div>

                        <div class="flex flex-wrap justify-end gap-2 pt-1">
                            <button type="button" @click="$dispatch('close-modal', 'scan-pembayaran')" class="rounded-xl border border-chalk-line px-4 py-2 text-sm font-medium">Batal</button>
                            <button type="submit" name="aksi" value="simpan" class="rounded-xl border border-court-green/30 bg-white px-4 py-2 text-sm font-semibold text-court-green hover:bg-court-green/10 transition">Simpan</button>
                            <button type="submit" name="aksi" value="simpan_cetak" class="rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream hover:bg-court-green/90 transition">Simpan &amp; Cetak</button>
                        </div>
                    </form>
                </div>
            </template>
        </x-modal>
    </div>
@endsection
