<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-8">
        <x-glass-card>
            <h2 class="font-serif text-lg font-bold text-court-green pb-3 mb-4 border-b border-chalk-line">Identitas, Jam Operasional &amp; Pembayaran</h2>
            <form method="POST" action="{{ route('admin.settings.umum') }}" class="space-y-4">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Desa / GOR</label>
                        <input type="text" name="nama_desa" value="{{ old('nama_desa', $settings['nama_desa']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">No. WhatsApp Admin (62...)</label>
                        <input type="text" name="nomor_wa_admin" value="{{ old('nomor_wa_admin', $settings['nomor_wa_admin']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Alamat Lengkap</label>
                    <input type="text" name="alamat" value="{{ old('alamat', $settings['alamat']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Teks Jam Operasional</label>
                        <input type="text" name="jam_operasional" value="{{ old('jam_operasional', $settings['jam_operasional']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Buka</label>
                        <input type="time" name="jam_buka" value="{{ old('jam_buka', substr($settings['jam_buka'], 0, 5)) }}" step="1800" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Tutup</label>
                        <input type="time" name="jam_tutup" value="{{ old('jam_tutup', substr($settings['jam_tutup'], 0, 5)) }}" step="1800" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-chalk-line">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Bank</label>
                        <input type="text" name="nama_bank" value="{{ old('nama_bank', $settings['nama_bank']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nomor Rekening</label>
                        <input type="text" name="nomor_rekening" value="{{ old('nomor_rekening', $settings['nomor_rekening']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Atas Nama</label>
                        <input type="text" name="atas_nama_rekening" value="{{ old('atas_nama_rekening', $settings['atas_nama_rekening']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Merchant QRIS</label>
                        <input type="text" name="qris_merchant_name" value="{{ old('qris_merchant_name', $settings['qris_merchant_name']) }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">NMID QRIS (Opsional)</label>
                        <input type="text" name="qris_nmid" value="{{ old('qris_nmid', $settings['qris_nmid']) }}" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Geo Latitude</label>
                        <input type="text" name="geo_lat" value="{{ old('geo_lat', $settings['geo_lat']) }}" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Geo Longitude</label>
                        <input type="text" name="geo_lng" value="{{ old('geo_lng', $settings['geo_lng']) }}" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                </div>

                <button type="submit" class="rounded-xl bg-court-green px-5 py-2.5 text-sm font-semibold text-shuttle-cream hover:bg-court-green/90 transition">
                    Simpan Pengaturan Umum
                </button>
            </form>
        </x-glass-card>
    </div>

    <div class="lg:col-span-4 space-y-5">
        <x-glass-card>
            <h3 class="font-serif text-base font-bold text-court-green mb-3">Logo &amp; Favicon (Maks 1 MB)</h3>
            @if (!empty($settings['logo_url']))
                <img src="{{ $settings['logo_url'] }}" alt="Logo" class="mb-3 h-20 w-20 rounded-xl object-contain border border-chalk-line bg-white p-1">
            @endif
            <form method="POST" action="{{ route('admin.settings.logo') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,.svg" required class="block w-full text-xs">
                <button type="submit" class="w-full rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white">Unggah Logo</button>
            </form>
        </x-glass-card>

        <x-glass-card>
            <h3 class="font-serif text-base font-bold text-court-green mb-3">Gambar QRIS (Maks 5 MB)</h3>
            @if (!empty($settings['qris_image_url']))
                <img src="{{ $settings['qris_image_url'] }}" alt="QRIS" class="mb-3 max-h-40 rounded-xl object-contain border border-chalk-line bg-white p-1">
            @endif
            <form method="POST" action="{{ route('admin.settings.qris') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="file" name="qris" accept=".jpg,.jpeg,.png,.webp" required class="block w-full text-xs">
                <button type="submit" class="w-full rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white">Unggah QRIS</button>
            </form>
        </x-glass-card>
    </div>
</div>
