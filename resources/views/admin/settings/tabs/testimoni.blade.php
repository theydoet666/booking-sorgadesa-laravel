<div class="space-y-4">
    <div class="flex justify-end">
        <button type="button" @click="$dispatch('open-modal', 'add-testimoni')" class="rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white">+ Tambah Testimoni</button>
    </div>

    <x-glass-card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                        <th class="py-2.5 pr-4">Nama</th>
                        <th class="py-2.5 pr-4">Platform</th>
                        <th class="py-2.5 pr-4">Rating</th>
                        <th class="py-2.5 pr-4">Komentar</th>
                        <th class="py-2.5 pr-4">Status</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-chalk-line/70">
                    @foreach ($testimonis as $t)
                        <tr>
                            <td class="py-3 pr-4 font-semibold">{{ $t->nama }}</td>
                            <td class="py-3 pr-4 text-xs">{{ $t->platform->value }}</td>
                            <td class="py-3 pr-4 font-mono">{{ $t->rating }}/5</td>
                            <td class="py-3 pr-4 text-xs max-w-xs truncate">{{ $t->komentar }}</td>
                            <td class="py-3 pr-4"><x-badge :variant="$t->status->value">{{ $t->status->value }}</x-badge></td>
                            <td class="py-3 text-right">
                                <form method="POST" action="{{ route('admin.settings.testimoni.destroy', $t) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-status-danger/15 px-2.5 py-1 text-[11px] font-semibold text-status-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$testimonis" :show-per-page="false" class="mt-4" />
    </x-glass-card>

    <x-modal name="add-testimoni" title="Tambah Testimoni">
        <form method="POST" action="{{ route('admin.settings.testimoni.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="nama" placeholder="Nama pemberi ulasan" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                <select name="platform" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    @foreach (\App\Enums\PlatformTestimoni::cases() as $pl)
                        <option value="{{ $pl->value }}">{{ $pl->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <input type="number" name="rating" value="5" min="1" max="5" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                <input type="number" name="urutan" value="1" min="0" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                <select name="status" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    @foreach (\App\Enums\StatusPublikasi::cases() as $sp)
                        <option value="{{ $sp->value }}">{{ $sp->value }}</option>
                    @endforeach
                </select>
            </div>
            <textarea name="komentar" rows="3" placeholder="Komentar" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm"></textarea>
            <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-xs">
            <button type="submit" class="w-full rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan Testimoni</button>
        </form>
    </x-modal>
</div>
