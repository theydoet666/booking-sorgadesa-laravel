<div class="space-y-4">
    <div class="flex justify-end">
        <button type="button" @click="$dispatch('open-modal', 'add-galeri')" class="rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white">+ Unggah Foto Galeri</button>
    </div>

    <x-glass-card>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($galeris as $foto)
                <div class="rounded-2xl border border-chalk-line bg-white p-3 space-y-2">
                    <img src="{{ $foto->url_foto }}" alt="{{ $foto->judul }}" class="h-36 w-full rounded-xl object-cover">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold truncate">{{ $foto->judul ?? 'Tanpa judul' }}</p>
                        <x-badge :variant="$foto->status->value">{{ $foto->status->value }}</x-badge>
                    </div>
                    <form method="POST" action="{{ route('admin.settings.galeri.destroy', $foto) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="w-full rounded-lg bg-status-danger/15 py-1.5 text-xs font-semibold text-status-danger">Hapus</button>
                    </form>
                </div>
            @endforeach
        </div>
        <x-pagination :paginator="$galeris" :show-per-page="false" class="mt-4" />
    </x-glass-card>

    <x-modal name="add-galeri" title="Tambah Foto Galeri">
        <form method="POST" action="{{ route('admin.settings.galeri.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" required class="block w-full text-xs">
            <input type="text" name="judul" placeholder="Judul foto" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
            <div class="grid grid-cols-2 gap-3">
                <input type="number" name="urutan" value="1" min="0" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                <select name="status" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                </select>
            </div>
            <button type="submit" class="w-full rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan Foto</button>
        </form>
    </x-modal>
</div>
