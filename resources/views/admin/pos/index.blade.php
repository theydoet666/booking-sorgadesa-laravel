@extends('layouts.admin')

@section('title', 'Point of Sale (POS)')

@section('content')
    <div class="space-y-5">
        @if ($tab === 'kasir')
            <!-- Kasir Tab -->
            <div
                x-data="posKasir({
                    products: @js($produkAktif->map(fn ($p) => [
                        'id' => $p->id,
                        'kode' => $p->kode_produk,
                        'nama' => $p->nama_produk,
                        'kategori' => $p->kategori->value,
                        'harga_jual' => (float) $p->harga_jual,
                        'stok' => (int) $p->stok,
                        'satuan' => $p->satuan,
                    ])->values()),
                    checkoutUrl: @js(route('admin.pos.checkout')),
                    csrfToken: @js(csrf_token()),
                })"
                class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start"
            >
                <!-- Katalog Produk -->
                <div class="lg:col-span-7 space-y-4">
                    <x-glass-card>
                        <div class="flex flex-col sm:flex-row gap-3 justify-between">
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="cat in ['Semua', 'Bola', 'Makanan', 'Minuman']" :key="cat">
                                    <button
                                        type="button"
                                        @click="kategori = cat"
                                        :class="kategori === cat ? 'bg-court-green text-shuttle-cream' : 'bg-chalk-line/70 text-net-charcoal hover:bg-chalk-line'"
                                        class="rounded-xl px-3 py-1.5 text-xs font-semibold transition"
                                        x-text="cat"
                                    ></button>
                                </template>
                            </div>
                            <input type="text" x-model="search" placeholder="Cari produk..." class="rounded-xl border border-chalk-line bg-white px-3 py-1.5 text-sm focus:border-court-green focus:outline-none">
                        </div>

                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <template x-for="p in filteredProducts" :key="p.id">
                                <div class="rounded-2xl border border-chalk-line bg-white/80 p-3.5 flex flex-col justify-between gap-3">
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] font-semibold uppercase tracking-wider text-rattan-gold" x-text="p.kategori"></span>
                                            <span class="text-[11px] font-mono" :class="p.stok === 0 ? 'text-status-danger font-bold' : 'text-net-charcoal/65'" x-text="'Stok: ' + p.stok + ' ' + p.satuan"></span>
                                        </div>
                                        <p class="mt-1 font-semibold text-net-charcoal" x-text="p.nama"></p>
                                        <p class="mt-0.5 font-mono text-sm font-bold text-court-green" x-text="formatRp(p.harga_jual)"></p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="addToCart(p)"
                                        :disabled="p.stok <= 0 || cartQty(p.id) >= p.stok"
                                        class="w-full rounded-xl bg-court-green px-3 py-2 text-xs font-semibold text-shuttle-cream hover:bg-court-green/90 disabled:opacity-40 disabled:cursor-not-allowed transition"
                                    >
                                        <span x-show="p.stok > 0">+ Tambah ke Keranjang</span>
                                        <span x-show="p.stok <= 0" x-cloak>Stok Habis</span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </x-glass-card>
                </div>

                <!-- Keranjang & Checkout -->
                <div class="lg:col-span-5">
                    <x-glass-card class="space-y-4">
                        <h2 class="font-serif text-lg font-bold text-court-green pb-3 border-b border-chalk-line">Keranjang Belanja</h2>

                        <template x-if="cart.length === 0">
                            <p class="py-6 text-center text-sm text-net-charcoal/60">Belum ada item di keranjang.</p>
                        </template>

                        <div class="space-y-2.5 max-h-64 overflow-y-auto" x-show="cart.length > 0">
                            <template x-for="item in cart" :key="item.produk_id">
                                <div class="flex items-center justify-between gap-2 rounded-xl border border-chalk-line bg-white p-2.5 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-semibold truncate" x-text="item.nama"></p>
                                        <p class="font-mono text-net-charcoal/65" x-text="formatRp(item.harga_jual) + ' × ' + item.qty"></p>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button" @click="decrement(item.produk_id)" class="h-7 w-7 rounded-lg bg-chalk-line font-bold hover:bg-status-inactive/40">-</button>
                                        <span class="w-6 text-center font-mono font-semibold" x-text="item.qty"></span>
                                        <button type="button" @click="increment(item.produk_id)" :disabled="item.qty >= item.stok" class="h-7 w-7 rounded-lg bg-chalk-line font-bold hover:bg-smash-lime/50 disabled:opacity-40">+</button>
                                        <button type="button" @click="remove(item.produk_id)" class="ml-1 text-status-danger hover:underline">Hapus</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="pt-3 border-t border-chalk-line space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold">Total Belanja</span>
                                <span class="font-mono text-xl font-bold text-court-green" x-text="formatRp(totalBelanja)"></span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Nama Konsumen (Opsional)</label>
                                <input type="text" x-model="namaKonsumen" placeholder="Misal: Pak Made" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Hubungkan ke Booking Hari Ini (Opsional)</label>
                                <select x-model="bookingId" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                    <option value="">-- Tidak dihubungkan --</option>
                                    @foreach ($bookingHariIni as $bh)
                                        <option value="{{ $bh->id }}">{{ $bh->kode_booking }} · {{ $bh->nama_pemesan }} ({{ $bh->lapangan->nama_lapangan }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Metode Pembayaran</label>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach (\App\Enums\MetodeBayar::cases() as $mb)
                                        <button
                                            type="button"
                                            @click="metodeBayar = @js($mb->value)"
                                            :class="metodeBayar === @js($mb->value) ? 'bg-court-green text-shuttle-cream' : 'bg-white border border-chalk-line text-net-charcoal'"
                                            class="rounded-xl py-2 text-xs font-semibold transition"
                                        >
                                            {{ $mb->value }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div x-show="isTunai" class="space-y-2 rounded-xl border border-chalk-line bg-white p-3">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Uang Diterima</label>
                                    <input
                                        type="number"
                                        x-model.number="nominalBayar"
                                        min="0"
                                        step="any"
                                        :placeholder="formatRp(totalBelanja)"
                                        class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono focus:border-court-green focus:outline-none"
                                    >
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" @click="nominalBayar = totalBelanja" class="rounded-lg border border-chalk-line bg-shuttle-cream px-2.5 py-1 text-[11px] font-semibold hover:bg-chalk-line transition">Uang Pas</button>
                                    <button type="button" @click="nominalBayar = 50000" class="rounded-lg border border-chalk-line bg-shuttle-cream px-2.5 py-1 text-[11px] font-semibold hover:bg-chalk-line transition">Rp 50.000</button>
                                    <button type="button" @click="nominalBayar = 100000" class="rounded-lg border border-chalk-line bg-shuttle-cream px-2.5 py-1 text-[11px] font-semibold hover:bg-chalk-line transition">Rp 100.000</button>
                                </div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-net-charcoal/70">Kembalian</span>
                                    <span
                                        class="font-mono font-bold"
                                        :class="uangKurang ? 'text-status-danger' : 'text-court-green'"
                                        x-text="uangKurang ? 'Kurang ' + formatRp(totalBelanja - (Number(nominalBayar) || 0)) : formatRp(kembalian)"
                                    ></span>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="submitCheckout()"
                                :disabled="cart.length === 0 || submitting || uangKurang"
                                class="w-full rounded-xl bg-court-green px-4 py-3 text-sm font-semibold text-shuttle-cream hover:bg-court-green/90 disabled:opacity-50 transition"
                            >
                                <span x-show="!submitting">Selesaikan Transaksi</span>
                                <span x-show="submitting" x-cloak>Memproses...</span>
                            </button>
                        </div>
                    </x-glass-card>
                </div>
            </div>

            <script>
                function formatRp(val) {
                    return 'Rp ' + Math.round(Number(val || 0)).toLocaleString('id-ID');
                }

                function posKasir(cfg) {
                    return {
                        products: cfg.products,
                        kategori: 'Semua',
                        search: '',
                        cart: [],
                        namaKonsumen: '',
                        bookingId: '',
                        metodeBayar: 'Tunai',
                        nominalBayar: '',
                        submitting: false,
                        get filteredProducts() {
                            const q = this.search.trim().toLowerCase();
                            return this.products.filter(p => {
                                const matchCat = this.kategori === 'Semua' || p.kategori === this.kategori;
                                const matchQ = q === '' || p.nama.toLowerCase().includes(q) || p.kode.toLowerCase().includes(q);
                                return matchCat && matchQ;
                            });
                        },
                        get totalBelanja() {
                            return this.cart.reduce((sum, it) => sum + (it.harga_jual * it.qty), 0);
                        },
                        get isTunai() {
                            return this.metodeBayar === 'Tunai';
                        },
                        get nominalDibayar() {
                            const input = Number(this.nominalBayar || 0);
                            return this.isTunai && input > 0 ? input : this.totalBelanja;
                        },
                        get kembalian() {
                            return Math.max(0, this.nominalDibayar - this.totalBelanja);
                        },
                        get uangKurang() {
                            return this.isTunai
                                && this.nominalBayar !== ''
                                && this.nominalBayar !== null
                                && Number(this.nominalBayar) < this.totalBelanja;
                        },
                        cartQty(id) {
                            return this.cart.find(i => i.produk_id === id)?.qty || 0;
                        },
                        addToCart(p) {
                            const existing = this.cart.find(i => i.produk_id === p.id);
                            if (existing) {
                                if (existing.qty < p.stok) existing.qty++;
                            } else if (p.stok > 0) {
                                this.cart.push({ produk_id: p.id, nama: p.nama, harga_jual: p.harga_jual, stok: p.stok, qty: 1 });
                            }
                        },
                        increment(id) {
                            const item = this.cart.find(i => i.produk_id === id);
                            if (item && item.qty < item.stok) item.qty++;
                        },
                        decrement(id) {
                            const idx = this.cart.findIndex(i => i.produk_id === id);
                            if (idx === -1) return;
                            if (this.cart[idx].qty > 1) {
                                this.cart[idx].qty--;
                            } else {
                                this.cart.splice(idx, 1);
                            }
                        },
                        remove(id) {
                            this.cart = this.cart.filter(i => i.produk_id !== id);
                        },
                        async submitCheckout() {
                            if (this.cart.length === 0 || this.uangKurang) return;
                            const ok = await window.SorgaAlert.confirm(
                                'Selesaikan Transaksi?',
                                `Selesaikan transaksi senilai ${formatRp(this.totalBelanja)}?`,
                                'Ya, Bayar',
                                'Batal'
                            );
                            if (!ok) return;

                            this.submitting = true;
                            try {
                                const res = await fetch(cfg.checkoutUrl, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': cfg.csrfToken,
                                    },
                                    body: JSON.stringify({
                                        items: this.cart.map(i => ({ produk_id: i.produk_id, qty: i.qty })),
                                        metode_bayar: this.metodeBayar,
                                        nominal_bayar: this.nominalDibayar,
                                        nama_konsumen: this.namaKonsumen || null,
                                        booking_id: this.bookingId || null,
                                    }),
                                });
                                const data = await res.json();
                                if (res.status === 201) {
                                    const { isConfirmed } = await window.Swal.fire({
                                        icon: 'success',
                                        iconColor: '#1B4A3F',
                                        title: 'Transaksi Berhasil',
                                        html: `Kode: <b>${data.kode_transaksi}</b><br>Total: <b>${formatRp(data.total_belanja)}</b>`,
                                        showCancelButton: true,
                                        confirmButtonText: 'Cetak Struk',
                                        cancelButtonText: 'Selesai',
                                        confirmButtonColor: '#1B4A3F',
                                        cancelButtonColor: '#B9B6A8',
                                        background: '#F7F4EC',
                                        color: '#22261F',
                                        reverseButtons: true,
                                        customClass: {
                                            popup: 'rounded-2xl border border-[#F1EDE0] shadow-xl',
                                            title: 'font-serif text-[#1B4A3F]',
                                            confirmButton: 'rounded-xl px-5 py-2.5 font-semibold',
                                            cancelButton: 'rounded-xl px-5 py-2.5 font-semibold text-[#22261F]',
                                        },
                                    });
                                    if (isConfirmed && data.struk_url) {
                                        window.open(data.struk_url, '_blank');
                                    }
                                    window.location.reload();
                                    return;
                                }
                                window.SorgaAlert.error('Transaksi Gagal', data.message || 'Periksa stok atau data transaksi.');
                            } catch {
                                window.SorgaAlert.error('Koneksi Terputus', 'Silakan coba lagi.');
                            } finally {
                                this.submitting = false;
                            }
                        },
                    };
                }
            </script>
        @elseif ($tab === 'riwayat')
            <!-- Riwayat Transaksi Tab -->
            <div class="space-y-4">
                <x-glass-card>
                    <form method="GET" action="{{ route('admin.pos.index') }}" class="flex flex-wrap items-end justify-between gap-3">
                        <input type="hidden" name="tab" value="riwayat">
                        <div class="flex flex-wrap gap-3 items-end">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Tanggal Transaksi</label>
                                <input type="date" name="tanggal" value="{{ $riwayatTanggal }}" onchange="this.form.submit()" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                            </div>
                            <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-xs font-semibold text-shuttle-cream">Tampilkan</button>
                        </div>
                        <a href="{{ route('admin.pos.index', ['tab' => 'kasir']) }}" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold hover:bg-chalk-line transition inline-flex items-center gap-1.5">
                            <i data-lucide="arrow-left" class="w-4 h-4"></i>
                            <span>Kembali ke Kasir</span>
                        </a>
                    </form>
                </x-glass-card>

                <x-glass-card>
                    @if ($riwayat->isEmpty())
                        <x-empty-state icon="receipt" title="Belum ada transaksi" description="Tidak ada transaksi POS pada tanggal yang dipilih." />
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                                        <th class="py-2.5 pr-4">Waktu</th>
                                        <th class="py-2.5 pr-4">Kode</th>
                                        <th class="py-2.5 pr-4">Kasir</th>
                                        <th class="py-2.5 pr-4">Konsumen</th>
                                        <th class="py-2.5 pr-4">Metode</th>
                                        <th class="py-2.5 pr-4">Item</th>
                                        <th class="py-2.5 pr-4">Total</th>
                                        <th class="py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-chalk-line/70">
                                    @foreach ($riwayat as $trx)
                                        <tr class="hover:bg-white/60">
                                            <td class="py-3 pr-4 font-mono text-xs whitespace-nowrap">{{ $trx->tanggal->format('H:i') }}</td>
                                            <td class="py-3 pr-4 font-mono text-xs font-semibold text-court-green whitespace-nowrap">{{ $trx->kode_transaksi }}</td>
                                            <td class="py-3 pr-4 whitespace-nowrap">{{ $trx->kasir_nama }}</td>
                                            <td class="py-3 pr-4">{{ $trx->nama_konsumen ?? '-' }}</td>
                                            <td class="py-3 pr-4 text-xs whitespace-nowrap">{{ $trx->metode_bayar->value }}</td>
                                            <td class="py-3 pr-4 font-mono text-xs whitespace-nowrap">{{ $trx->items_count }} item</td>
                                            <td class="py-3 pr-4 font-semibold whitespace-nowrap"><x-currency :amount="$trx->total_belanja" /></td>
                                            <td class="py-3 text-right whitespace-nowrap">
                                                <a
                                                    href="{{ route('admin.pos.struk', $trx) }}"
                                                    target="_blank"
                                                    class="rounded-lg border border-chalk-line bg-white px-2.5 py-1 text-[11px] font-semibold hover:bg-chalk-line inline-flex items-center gap-1"
                                                >
                                                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                                    <span>Cetak</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <x-pagination :paginator="$riwayat" :show-per-page="false" class="mt-4" />
                    @endif
                </x-glass-card>
            </div>
        @else
            <!-- Inventaris Tab (Admin+) -->
            <div x-data="{
                editProduk: null,
                openEdit(p) {
                    this.editProduk = p;
                    $dispatch('open-modal', 'edit-produk');
                },
                async confirmDelete(form, nama) {
                    const ok = await window.SorgaAlert.confirm('Hapus Produk?', `Hapus produk ${nama}?`);
                    if (ok) form.submit();
                }
            }" class="space-y-4">
                <x-glass-card>
                    <form method="GET" action="{{ route('admin.pos.index') }}" class="flex flex-wrap items-end justify-between gap-3">
                        <input type="hidden" name="tab" value="inventaris">
                        <div class="flex flex-wrap gap-3 items-end">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Kategori</label>
                                <select name="kategori" onchange="this.form.submit()" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                    <option value="">Semua Kategori</option>
                                    @foreach (\App\Enums\KategoriProduk::cases() as $kat)
                                        <option value="{{ $kat->value }}" @selected($invKategori === $kat->value)>{{ $kat->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Cari</label>
                                <input type="text" name="q" value="{{ $invQ }}" placeholder="Nama atau kode produk..." class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                            </div>
                            <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-xs font-semibold text-shuttle-cream">Cari</button>
                        </div>
                        <button type="button" @click="$dispatch('open-modal', 'add-produk')" class="rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white hover:opacity-90 inline-flex items-center gap-1.5">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>Tambah Produk</span>
                        </button>
                    </form>
                </x-glass-card>

                <x-glass-card>
                    @if ($inventaris->isEmpty())
                        <x-empty-state icon="package" title="Belum ada produk" />
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                                        <th class="py-2.5 pr-4">Kode</th>
                                        <th class="py-2.5 pr-4">Nama Produk</th>
                                        <th class="py-2.5 pr-4">Kategori</th>
                                        <th class="py-2.5 pr-4">Modal</th>
                                        <th class="py-2.5 pr-4">Harga Jual</th>
                                        <th class="py-2.5 pr-4">Stok</th>
                                        <th class="py-2.5 pr-4">Status</th>
                                        <th class="py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-chalk-line/70">
                                    @foreach ($inventaris as $prod)
                                        <tr class="hover:bg-white/60">
                                            <td class="py-3 pr-4 font-mono text-xs font-semibold text-court-green whitespace-nowrap">{{ $prod->kode_produk }}</td>
                                            <td class="py-3 pr-4 font-semibold">{{ $prod->nama_produk }}</td>
                                            <td class="py-3 pr-4 text-xs">{{ $prod->kategori->value }}</td>
                                            <td class="py-3 pr-4 whitespace-nowrap"><x-currency :amount="$prod->harga_modal" /></td>
                                            <td class="py-3 pr-4 whitespace-nowrap font-semibold"><x-currency :amount="$prod->harga_jual" /></td>
                                            <td class="py-3 pr-4 font-mono whitespace-nowrap">{{ $prod->stok }} {{ $prod->satuan }}</td>
                                            <td class="py-3 pr-4 whitespace-nowrap"><x-badge :variant="$prod->status->value">{{ $prod->status->value }}</x-badge></td>
                                            <td class="py-3 text-right whitespace-nowrap">
                                                <div class="flex justify-end gap-1">
                                                    <button
                                                        type="button"
                                                        @click="openEdit(@js([
                                                            'action' => route('admin.pos.produk.update', $prod),
                                                            'nama_produk' => $prod->nama_produk,
                                                            'kategori' => $prod->kategori->value,
                                                            'harga_modal' => (float) $prod->harga_modal,
                                                            'harga_jual' => (float) $prod->harga_jual,
                                                            'stok' => $prod->stok,
                                                            'satuan' => $prod->satuan,
                                                            'status' => $prod->status->value,
                                                        ]))"
                                                        class="rounded-lg border border-chalk-line bg-white px-2.5 py-1 text-[11px] font-semibold hover:bg-chalk-line"
                                                    >
                                                        Ubah
                                                    </button>
                                                    <form method="POST" action="{{ route('admin.pos.produk.destroy', $prod) }}" @submit.prevent="confirmDelete($el, @js($prod->nama_produk))">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="rounded-lg bg-status-danger/15 px-2.5 py-1 text-[11px] font-semibold text-status-danger hover:bg-status-danger/25">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <x-pagination :paginator="$inventaris" :show-per-page="false" class="mt-4" />
                    @endif
                </x-glass-card>

                <!-- Modal Tambah Produk -->
                <x-modal name="add-produk" title="Tambah Produk Baru">
                    <form method="POST" action="{{ route('admin.pos.produk.store') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Produk</label>
                                <input type="text" name="nama_produk" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Kategori</label>
                                <select name="kategori" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                    @foreach (\App\Enums\KategoriProduk::cases() as $kat)
                                        <option value="{{ $kat->value }}">{{ $kat->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Harga Modal</label>
                                <input type="number" name="harga_modal" min="0" step="100" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Harga Jual</label>
                                <input type="number" name="harga_jual" min="1" step="100" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Stok</label>
                                <input type="number" name="stok" min="0" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Satuan</label>
                                <input type="text" name="satuan" value="Pcs" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Status</label>
                                <select name="status" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                    <option value="Aktif">Aktif</option>
                                    <option value="Nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="$dispatch('close-modal', 'add-produk')" class="rounded-xl border border-chalk-line px-4 py-2 text-sm font-medium">Batal</button>
                            <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan Produk</button>
                        </div>
                    </form>
                </x-modal>

                <!-- Modal Edit Produk -->
                <x-modal name="edit-produk" title="Ubah Produk">
                    <template x-if="editProduk">
                        <form method="POST" :action="editProduk.action" class="space-y-4">
                            @csrf @method('PUT')
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Produk</label>
                                    <input type="text" name="nama_produk" x-model="editProduk.nama_produk" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Kategori</label>
                                    <select name="kategori" x-model="editProduk.kategori" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                        @foreach (\App\Enums\KategoriProduk::cases() as $kat)
                                            <option value="{{ $kat->value }}">{{ $kat->value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Harga Modal</label>
                                    <input type="number" name="harga_modal" x-model="editProduk.harga_modal" min="0" step="100" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Harga Jual</label>
                                    <input type="number" name="harga_jual" x-model="editProduk.harga_jual" min="1" step="100" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Stok</label>
                                    <input type="number" name="stok" x-model="editProduk.stok" min="0" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Satuan</label>
                                    <input type="text" name="satuan" x-model="editProduk.satuan" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Status</label>
                                    <select name="status" x-model="editProduk.status" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                        <option value="Aktif">Aktif</option>
                                        <option value="Nonaktif">Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="$dispatch('close-modal', 'edit-produk')" class="rounded-xl border border-chalk-line px-4 py-2 text-sm font-medium">Batal</button>
                                <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan Perubahan</button>
                            </div>
                        </form>
                    </template>
                </x-modal>
            </div>
        @endif
    </div>
@endsection
