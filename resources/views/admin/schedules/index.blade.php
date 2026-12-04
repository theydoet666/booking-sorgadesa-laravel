@extends('layouts.admin')

@section('title', 'Jadwal Rutin Member')

@section('content')
    <div x-data="{
        editJadwal: null,
        selectedIds: @js($jadwalAktif->pluck('id')->all()),
        allIds: @js($jadwalAktif->pluck('id')->all()),
        toggleAll(checked) {
            this.selectedIds = checked ? [...this.allIds] : [];
        },
        openEdit(j) {
            this.editJadwal = j;
            $dispatch('open-modal', 'edit-schedule');
        },
        async confirmAction(form, title, text) {
            const ok = await window.SorgaAlert.confirm(title, text);
            if (ok) form.submit();
        }
    }" class="space-y-5">
        @can('manage-schedules')
            <!-- Generator Slot Panel -->
            <x-glass-card>
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 mb-4 border-b border-chalk-line">
                    <div>
                        <h2 class="font-serif text-lg font-bold text-court-green">Generator Slot Jadwal Rutin</h2>
                        <p class="text-xs text-net-charcoal/70">Buat otomatis booking berstatus Dikonfirmasi untuk jadwal aktif yang dipilih.</p>
                    </div>
                    <button type="button" @click="$dispatch('open-modal', 'add-schedule')" class="rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white hover:opacity-90 transition inline-flex items-center gap-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Tambah Jadwal</span>
                    </button>
                </div>

                @if ($jadwalAktif->isEmpty())
                    <p class="text-sm text-net-charcoal/70">Belum ada jadwal rutin berstatus Aktif untuk di-generate.</p>
                @else
                    <form method="POST" action="{{ route('admin.schedules.generate') }}" class="space-y-4">
                        @csrf
                        <div class="flex flex-wrap items-center gap-4">
                            <span class="text-xs font-semibold uppercase tracking-wider text-net-charcoal/70">Rentang Generate:</span>
                            @foreach ([7, 30, 90] as $optDays)
                                <label class="inline-flex items-center gap-1.5 text-sm cursor-pointer">
                                    <input type="radio" name="days" value="{{ $optDays }}" @checked($optDays === 30) class="text-court-green focus:ring-court-green">
                                    <span>{{ $optDays }} Hari</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="rounded-xl border border-chalk-line bg-white/70 p-3 space-y-2">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-court-green cursor-pointer pb-1 border-b border-chalk-line w-full">
                                <input type="checkbox" :checked="selectedIds.length === allIds.length" @change="toggleAll($event.target.checked)" class="rounded border-chalk-line text-court-green">
                                <span>Pilih Semua Jadwal Aktif ({{ $jadwalAktif->count() }})</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 pt-1 max-h-44 overflow-y-auto">
                                @foreach ($jadwalAktif as $ja)
                                    <label class="flex items-start gap-2 text-xs cursor-pointer rounded-lg p-1.5 hover:bg-chalk-line/50">
                                        <input type="checkbox" name="jadwal_ids[]" value="{{ $ja->id }}" x-model="selectedIds" class="mt-0.5 rounded border-chalk-line text-court-green">
                                        <span>
                                            <strong class="text-court-green">{{ $ja->member->nama }}</strong>
                                            <span class="block font-mono text-[11px] text-net-charcoal/70">{{ $ja->lapangan->nama_lapangan }} · {{ $ja->hari }} ({{ substr($ja->jam_mulai, 0, 5) }}-{{ substr($ja->jam_selesai, 0, 5) }})</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <button type="submit" class="rounded-xl bg-court-green px-5 py-2.5 text-sm font-semibold text-shuttle-cream hover:bg-court-green/90 transition inline-flex items-center gap-2">
                            <i data-lucide="play" class="w-4 h-4"></i>
                            <span>Jalankan Generator</span>
                        </button>
                    </form>
                @endif
            </x-glass-card>
        @endcan

        <!-- Tabel Daftar Jadwal -->
        <x-glass-card>
            @if ($jadwals->isEmpty())
                <x-empty-state icon="repeat" title="Belum ada jadwal rutin member" description="Tambahkan jadwal langganan mingguan untuk member tetap." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                                <th class="py-2.5 pr-4">Kode</th>
                                <th class="py-2.5 pr-4">Member</th>
                                <th class="py-2.5 pr-4">Lapangan</th>
                                <th class="py-2.5 pr-4">Hari &amp; Jam</th>
                                <th class="py-2.5 pr-4">Periode</th>
                                <th class="py-2.5 pr-4">Status</th>
                                <th class="py-2.5 pr-4">Catatan</th>
                                @can('manage-schedules')
                                    <th class="py-2.5 text-right">Aksi</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-chalk-line/70">
                            @foreach ($jadwals as $j)
                                <tr class="hover:bg-white/60">
                                    <td class="py-3 pr-4 font-mono text-xs font-semibold text-court-green whitespace-nowrap">{{ $j->kode_jadwal }}</td>
                                    <td class="py-3 pr-4">
                                        <p class="font-semibold">{{ $j->member->nama }}</p>
                                        <p class="text-xs font-mono text-net-charcoal/65">{{ $j->member->no_hp }}</p>
                                    </td>
                                    <td class="py-3 pr-4 whitespace-nowrap">{{ $j->lapangan->nama_lapangan }}</td>
                                    <td class="py-3 pr-4 whitespace-nowrap">
                                        <p class="font-medium">{{ $j->hari }}</p>
                                        <p class="text-xs font-mono text-net-charcoal/70">{{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}</p>
                                    </td>
                                    <td class="py-3 pr-4 font-mono text-xs whitespace-nowrap">
                                        {{ $j->tanggal_mulai_periode->format('Y-m-d') }}
                                        s.d.
                                        {{ $j->tanggal_akhir_periode?->format('Y-m-d') ?? 'Seterusnya' }}
                                    </td>
                                    <td class="py-3 pr-4 whitespace-nowrap">
                                        <x-badge :variant="$j->status->value">{{ $j->status->value }}</x-badge>
                                    </td>
                                    <td class="py-3 pr-4 text-xs text-net-charcoal/75">{{ $j->catatan ?? '-' }}</td>
                                    @can('manage-schedules')
                                        <td class="py-3 text-right whitespace-nowrap">
                                            <div class="flex justify-end gap-1">
                                                <button
                                                    type="button"
                                                    @click="openEdit(@js([
                                                        'action' => route('admin.schedules.update', $j),
                                                        'nama_member' => $j->member->nama,
                                                        'no_hp' => $j->member->no_hp,
                                                        'lapangan_id' => $j->lapangan_id,
                                                        'hari' => $j->hari,
                                                        'jam_mulai' => substr($j->jam_mulai, 0, 5),
                                                        'jam_selesai' => substr($j->jam_selesai, 0, 5),
                                                        'tanggal_mulai_periode' => $j->tanggal_mulai_periode->format('Y-m-d'),
                                                        'tanggal_akhir_periode' => $j->tanggal_akhir_periode?->format('Y-m-d') ?? '',
                                                        'catatan' => $j->catatan ?? '',
                                                    ]))"
                                                    class="rounded-lg border border-chalk-line bg-white px-2.5 py-1 text-[11px] font-semibold hover:bg-chalk-line"
                                                >
                                                    Ubah
                                                </button>
                                                <form method="POST" action="{{ route('admin.schedules.toggle', $j) }}" @submit.prevent="confirmAction($el, 'Ubah Status Jadwal?', 'Status jadwal akan diubah.')">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="rounded-lg border border-rattan-gold/40 px-2.5 py-1 text-[11px] font-semibold text-[#7A5423] hover:bg-rattan-gold/15">
                                                        {{ $j->status === \App\Enums\StatusAkun::Aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.schedules.destroy', $j) }}" @submit.prevent="confirmAction($el, 'Hapus Jadwal?', 'Booking yang sudah ter-generate tidak akan terhapus.')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="rounded-lg bg-status-danger/15 px-2.5 py-1 text-[11px] font-semibold text-status-danger hover:bg-status-danger/25">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    @endcan
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-pagination :paginator="$jadwals" :show-per-page="false" class="mt-4" />
            @endif
        </x-glass-card>

        @can('manage-schedules')
            <!-- Modal Tambah Jadwal -->
            <x-modal name="add-schedule" title="Tambah Jadwal Rutin">
                <form method="POST" action="{{ route('admin.schedules.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Member</label>
                            <input type="text" name="nama_member" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">No. HP / WA</label>
                            <input type="text" name="no_hp" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Lapangan</label>
                            <select name="lapangan_id" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                @foreach ($lapanganAktif as $lap)
                                    <option value="{{ $lap->id }}">{{ $lap->nama_lapangan }} (Member Rp {{ \App\Support\Rupiah::format($lap->harga_member) }}/jam)</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Hari</label>
                            <input type="text" name="hari" placeholder="Senin,Rabu atau Setiap Hari" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Mulai</label>
                            <input type="time" name="jam_mulai" value="18:00" step="1800" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Selesai</label>
                            <input type="time" name="jam_selesai" value="20:00" step="1800" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Mulai Periode</label>
                            <input type="date" name="tanggal_mulai_periode" value="{{ now('Asia/Makassar')->toDateString() }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Akhir Periode (Opsional)</label>
                            <input type="date" name="tanggal_akhir_periode" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Catatan</label>
                        <input type="text" name="catatan" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="$dispatch('close-modal', 'add-schedule')" class="rounded-xl border border-chalk-line px-4 py-2 text-sm font-medium">Batal</button>
                        <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan Jadwal</button>
                    </div>
                </form>
            </x-modal>

            <!-- Modal Edit Jadwal -->
            <x-modal name="edit-schedule" title="Ubah Jadwal Rutin">
                <template x-if="editJadwal">
                    <form method="POST" :action="editJadwal.action" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Member</label>
                                <input type="text" name="nama_member" x-model="editJadwal.nama_member" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">No. HP / WA</label>
                                <input type="text" name="no_hp" x-model="editJadwal.no_hp" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Lapangan</label>
                                <select name="lapangan_id" x-model="editJadwal.lapangan_id" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                    @foreach ($lapanganAktif as $lap)
                                        <option value="{{ $lap->id }}">{{ $lap->nama_lapangan }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Hari</label>
                                <input type="text" name="hari" x-model="editJadwal.hari" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Mulai</label>
                                <input type="time" name="jam_mulai" x-model="editJadwal.jam_mulai" step="1800" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Selesai</label>
                                <input type="time" name="jam_selesai" x-model="editJadwal.jam_selesai" step="1800" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Mulai Periode</label>
                                <input type="date" name="tanggal_mulai_periode" x-model="editJadwal.tanggal_mulai_periode" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Akhir Periode</label>
                                <input type="date" name="tanggal_akhir_periode" x-model="editJadwal.tanggal_akhir_periode" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Catatan</label>
                            <input type="text" name="catatan" x-model="editJadwal.catatan" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="$dispatch('close-modal', 'edit-schedule')" class="rounded-xl border border-chalk-line px-4 py-2 text-sm font-medium">Batal</button>
                            <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </x-modal>
        @endcan
    </div>
@endsection
