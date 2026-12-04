<div x-data="{
    editLap: null,
    maintLap: null,
    openEdit(l) { this.editLap = l; $dispatch('open-modal', 'edit-lapangan'); },
    openMaint(l) { this.maintLap = l; $dispatch('open-modal', 'maint-lapangan'); }
}" class="space-y-4">
    <div class="flex justify-end">
        <button type="button" @click="$dispatch('open-modal', 'add-lapangan')" class="rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white">+ Tambah Lapangan</button>
    </div>

    <x-glass-card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                        <th class="py-2.5 pr-4">Kode</th>
                        <th class="py-2.5 pr-4">Nama</th>
                        <th class="py-2.5 pr-4">Tarif / Member</th>
                        <th class="py-2.5 pr-4">Status &amp; Ketersediaan</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-chalk-line/70">
                    @foreach ($lapangans as $lap)
                        <tr>
                            <td class="py-3 pr-4 font-mono text-xs font-semibold text-court-green">{{ $lap->kode_lapangan }}</td>
                            <td class="py-3 pr-4 font-semibold">{{ $lap->nama_lapangan }}</td>
                            <td class="py-3 pr-4 text-xs font-mono">
                                <x-currency :amount="$lap->harga_per_jam" /> / <x-currency :amount="$lap->harga_member" />
                            </td>
                            <td class="py-3 pr-4">
                                <x-badge :variant="$lap->status->value">{{ $lap->status->value }}</x-badge>
                                @if ($lap->status === \App\Enums\StatusLapangan::Maintenance && $lap->alasan_tutup)
                                    <p class="text-[11px] text-net-charcoal/65 mt-0.5">{{ $lap->alasan_tutup }}</p>
                                @endif
                            </td>
                            <td class="py-3 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-1">
                                    <button type="button" @click="openEdit(@js([
                                        'action' => route('admin.settings.lapangan.update', $lap),
                                        'kode_lapangan' => $lap->kode_lapangan,
                                        'nama_lapangan' => $lap->nama_lapangan,
                                        'harga_per_jam' => (float) $lap->harga_per_jam,
                                        'harga_member' => (float) $lap->harga_member,
                                        'status' => $lap->status->value,
                                        'keterangan' => $lap->keterangan ?? '',
                                    ]))" class="rounded-lg border border-chalk-line bg-white px-2.5 py-1 text-[11px] font-semibold">Ubah</button>

                                    @if ($lap->status !== \App\Enums\StatusLapangan::Maintenance)
                                        <button type="button" @click="openMaint(@js([
                                            'action' => route('admin.settings.lapangan.maintenance', $lap),
                                            'nama' => $lap->nama_lapangan,
                                        ]))" class="rounded-lg border border-status-pending/40 px-2.5 py-1 text-[11px] font-semibold text-[#9A5B0B]">Maintenance</button>
                                    @else
                                        <form method="POST" action="{{ route('admin.settings.lapangan.aktifkan', $lap) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="rounded-lg bg-court-green px-2.5 py-1 text-[11px] font-semibold text-shuttle-cream">Aktifkan Kembali</button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('admin.settings.lapangan.destroy', $lap) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-status-danger/15 px-2.5 py-1 text-[11px] font-semibold text-status-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$lapangans" :show-per-page="false" class="mt-4" />
    </x-glass-card>

    <x-modal name="add-lapangan" title="Tambah Lapangan">
        <form method="POST" action="{{ route('admin.settings.lapangan.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="kode_lapangan" placeholder="LAP-005" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono uppercase">
                <input type="text" name="nama_lapangan" placeholder="Lapangan 5" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <input type="number" name="harga_per_jam" placeholder="Harga/jam" min="0" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                <input type="number" name="harga_member" placeholder="Harga member" min="0" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
            </div>
            <select name="status" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                @foreach (\App\Enums\StatusLapangan::cases() as $sl)
                    <option value="{{ $sl->value }}">{{ $sl->value }}</option>
                @endforeach
            </select>
            <input type="text" name="keterangan" placeholder="Keterangan" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
            <button type="submit" class="w-full rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan</button>
        </form>
    </x-modal>

    <x-modal name="edit-lapangan" title="Ubah Lapangan">
        <template x-if="editLap">
            <form method="POST" :action="editLap.action" class="space-y-3">
                @csrf @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="kode_lapangan" x-model="editLap.kode_lapangan" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono uppercase">
                    <input type="text" name="nama_lapangan" x-model="editLap.nama_lapangan" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="number" name="harga_per_jam" x-model="editLap.harga_per_jam" min="0" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    <input type="number" name="harga_member" x-model="editLap.harga_member" min="0" required class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                </div>
                <select name="status" x-model="editLap.status" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    @foreach (\App\Enums\StatusLapangan::cases() as $sl)
                        <option value="{{ $sl->value }}">{{ $sl->value }}</option>
                    @endforeach
                </select>
                <input type="text" name="keterangan" x-model="editLap.keterangan" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                <button type="submit" class="w-full rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan Perubahan</button>
            </form>
        </template>
    </x-modal>

    <x-modal name="maint-lapangan" title="Setel Maintenance Lapangan">
        <template x-if="maintLap">
            <form method="POST" :action="maintLap.action" class="space-y-3">
                @csrf @method('PATCH')
                <p class="text-sm font-semibold text-court-green" x-text="maintLap.nama"></p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs mb-1">Tanggal Mulai</label>
                        <input type="date" name="tanggal_tutup_mulai" value="{{ now('Asia/Makassar')->toDateString() }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs mb-1">Tanggal Selesai (Opsional)</label>
                        <input type="date" name="tanggal_tutup_selesai" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <input type="text" name="alasan_tutup" placeholder="Alasan maintenance (wajib)" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                <button type="submit" class="w-full rounded-xl bg-status-pending px-4 py-2 text-sm font-semibold text-white">Simpan Maintenance</button>
            </form>
        </template>
    </x-modal>
</div>
