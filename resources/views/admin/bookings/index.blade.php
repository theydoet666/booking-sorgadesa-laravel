@extends('layouts.admin')

@section('title', 'Kelola Booking')

@section('content')
    <div x-data="{
        editBooking: null,
        openEdit(b) {
            this.editBooking = b;
            $dispatch('open-modal', 'edit-booking');
        },
        async confirmAction(form, title, text) {
            const ok = await window.SorgaAlert.confirm(title, text);
            if (ok) form.submit();
        },
        async promptDp(form, totalHarga) {
            const { value: nominal } = await window.Swal.fire({
                title: 'Masukkan Nominal DP',
                input: 'number',
                inputLabel: 'Harus lebih dari Rp 0 dan kurang dari Rp ' + Math.round(totalHarga).toLocaleString('id-ID'),
                inputAttributes: { min: 1, max: Math.max(1, Math.round(totalHarga) - 1), step: 1000 },
                showCancelButton: true,
                confirmButtonText: 'Simpan DP',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1B4A3F',
                background: '#F7F4EC',
            });
            if (nominal) {
                form.querySelector('input[name=nominal_dibayar]').value = nominal;
                form.submit();
            }
        }
    }">
        <!-- Filter & Action Bar -->
        <x-glass-card class="mb-5">
            <form method="GET" action="{{ route('admin.bookings.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Cari</label>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Nama, No. HP, atau Kode Booking" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm focus:border-court-green focus:outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Status Booking</label>
                    <select name="status" onchange="this.form.submit()" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm focus:border-court-green focus:outline-none">
                        <option value="">Semua Status</option>
                        @foreach (\App\Enums\StatusBooking::cases() as $st)
                            <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Pembayaran</label>
                    <select name="pembayaran" onchange="this.form.submit()" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm focus:border-court-green focus:outline-none">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\StatusPembayaran::cases() as $pb)
                            <option value="{{ $pb->value }}" @selected($filters['pembayaran'] === $pb->value)>{{ $pb->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="{{ $filters['tanggal'] }}" onchange="this.form.submit()" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono focus:border-court-green focus:outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-net-charcoal/70 mb-1">Urutkan</label>
                    <select name="urut" onchange="this.form.submit()" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm focus:border-court-green focus:outline-none">
                        <option value="terbaru" @selected($filters['urut'] === 'terbaru')>Terbaru Dibuat</option>
                        <option value="terlama" @selected($filters['urut'] === 'terlama')>Terlama Dibuat</option>
                        <option value="tanggal_asc" @selected($filters['urut'] === 'tanggal_asc')>Tanggal Main (Awal)</option>
                        <option value="tanggal_desc" @selected($filters['urut'] === 'tanggal_desc')>Tanggal Main (Akhir)</option>
                        <option value="nama_asc" @selected($filters['urut'] === 'nama_asc')>Nama A-Z</option>
                        <option value="biaya_desc" @selected($filters['urut'] === 'biaya_desc')>Biaya Tertinggi</option>
                    </select>
                </div>

                <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">

                <div class="lg:col-span-6 flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-chalk-line">
                    <div class="flex items-center gap-2">
                        <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-xs font-semibold text-shuttle-cream hover:bg-court-green/90 transition">Terapkan</button>
                        <a href="{{ route('admin.bookings.index') }}" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold hover:bg-chalk-line transition">Reset</a>
                    </div>
                    <button type="button" @click="$dispatch('open-modal', 'add-booking')" class="rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white hover:opacity-90 transition inline-flex items-center gap-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Tambah Booking Walk-In</span>
                    </button>
                </div>
            </form>
        </x-glass-card>

        <!-- Bookings Table -->
        <x-glass-card>
            @if ($bookings->isEmpty())
                <x-empty-state icon="calendar-x" title="Tidak ada data booking" description="Coba ubah kata kunci pencarian atau filter." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                                <th class="py-2.5 pr-4">Kode</th>
                                <th class="py-2.5 pr-4">Pemesan</th>
                                <th class="py-2.5 pr-4">Lapangan &amp; Jadwal</th>
                                <th class="py-2.5 pr-4">Total &amp; Bayar</th>
                                <th class="py-2.5 pr-4">Status</th>
                                <th class="py-2.5 pr-4">Sumber</th>
                                <th class="py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-chalk-line/70">
                            @foreach ($bookings as $b)
                                @php
                                    $isTerminal = in_array($b->status_booking, [\App\Enums\StatusBooking::Selesai, \App\Enums\StatusBooking::Dibatalkan], true);
                                @endphp
                                <tr class="hover:bg-white/60 align-top">
                                    <td class="py-3 pr-4 font-mono text-xs font-semibold text-court-green whitespace-nowrap">{{ $b->kode_booking }}</td>
                                    <td class="py-3 pr-4">
                                        <p class="font-semibold">{{ $b->nama_pemesan }}</p>
                                        <p class="text-xs font-mono text-net-charcoal/65">{{ $b->no_hp }}</p>
                                        @if ($b->catatan)
                                            <p class="mt-0.5 text-[11px] text-net-charcoal/60 max-w-[200px] truncate" title="{{ $b->catatan }}">{{ $b->catatan }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-4 whitespace-nowrap">
                                        <p class="font-medium">{{ $b->lapangan->nama_lapangan }}</p>
                                        <p class="text-xs font-mono text-net-charcoal/70">{{ $b->tanggal->format('Y-m-d') }} | {{ substr($b->jam_mulai, 0, 5) }}-{{ substr($b->jam_selesai, 0, 5) }}</p>
                                    </td>
                                    <td class="py-3 pr-4 whitespace-nowrap">
                                        <p class="font-semibold"><x-currency :amount="$b->total_harga" /></p>
                                        <div class="mt-1 flex items-center gap-1.5">
                                            <x-badge :variant="$b->status_pembayaran->value">{{ $b->status_pembayaran->value }}</x-badge>
                                            @if ((float) $b->nominal_dibayar > 0)
                                                <span class="text-[11px] font-mono text-net-charcoal/70">(<x-currency :amount="$b->nominal_dibayar" />)</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 pr-4 whitespace-nowrap">
                                        <x-badge :variant="$b->status_booking->value">{{ $b->status_booking->value }}</x-badge>
                                    </td>
                                    <td class="py-3 pr-4 text-xs whitespace-nowrap">{{ $b->sumber_booking->value }}</td>
                                    <td class="py-3 text-right whitespace-nowrap space-y-1.5">
                                        <div class="flex flex-wrap justify-end gap-1">
                                            @if ($b->status_booking === \App\Enums\StatusBooking::Pending)
                                                <form method="POST" action="{{ route('admin.bookings.status', $b) }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="Dikonfirmasi">
                                                    <button type="submit" class="rounded-lg bg-court-green px-2.5 py-1 text-[11px] font-semibold text-shuttle-cream hover:bg-court-green/90">Konfirmasi</button>
                                                </form>
                                            @endif
                                            @if ($b->status_booking === \App\Enums\StatusBooking::Dikonfirmasi)
                                                <form method="POST" action="{{ route('admin.bookings.status', $b) }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="Selesai">
                                                    <button type="submit" class="rounded-lg bg-smash-lime px-2.5 py-1 text-[11px] font-semibold text-net-charcoal hover:brightness-95">Selesai</button>
                                                </form>
                                            @endif
                                            @if (! $isTerminal)
                                                <form method="POST" action="{{ route('admin.bookings.status', $b) }}" @submit.prevent="confirmAction($el, 'Batalkan Booking?', 'Slot pada jadwal ini akan kembali tersedia.')">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="Dibatalkan">
                                                    <button type="submit" class="rounded-lg bg-status-danger/15 px-2.5 py-1 text-[11px] font-semibold text-status-danger hover:bg-status-danger/25">Batalkan</button>
                                                </form>
                                            @endif
                                            <button
                                                type="button"
                                                @click="openEdit(@js([
                                                    'id' => $b->id,
                                                    'action' => route('admin.bookings.update', $b),
                                                    'kode_booking' => $b->kode_booking,
                                                    'lapangan_id' => $b->lapangan_id,
                                                    'tanggal' => $b->tanggal->format('Y-m-d'),
                                                    'jam_mulai' => substr($b->jam_mulai, 0, 5),
                                                    'jam_selesai' => substr($b->jam_selesai, 0, 5),
                                                    'nama_pemesan' => $b->nama_pemesan,
                                                    'no_hp' => $b->no_hp,
                                                    'catatan' => $b->catatan ?? '',
                                                    'status_pembayaran' => $b->status_pembayaran->value,
                                                    'nominal_dibayar' => (float) $b->nominal_dibayar,
                                                    'terminal' => $isTerminal,
                                                ]))"
                                                class="rounded-lg border border-chalk-line bg-white px-2.5 py-1 text-[11px] font-semibold hover:bg-chalk-line"
                                            >
                                                Ubah
                                            </button>
                                        </div>

                                        @if (! $isTerminal)
                                            <div class="flex flex-wrap justify-end gap-1">
                                                @if ($b->status_pembayaran !== \App\Enums\StatusPembayaran::Lunas)
                                                    <form method="POST" action="{{ route('admin.bookings.payment', $b) }}" @submit.prevent="confirmAction($el, 'Tandai Lunas?', 'Nominal dibayar akan disetel penuh sesuai total harga.')">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="status_pembayaran" value="Lunas">
                                                        <button type="submit" class="rounded-lg border border-court-green/30 px-2 py-0.5 text-[10px] font-semibold text-court-green hover:bg-court-green/10">Set Lunas</button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('admin.bookings.payment', $b) }}" @submit.prevent="promptDp($el, {{ (float) $b->total_harga }})">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status_pembayaran" value="DP">
                                                    <input type="hidden" name="nominal_dibayar" value="0">
                                                    <button type="submit" class="rounded-lg border border-status-pending/40 px-2 py-0.5 text-[10px] font-semibold text-[#9A5B0B] hover:bg-status-pending/15">Set DP</button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-pagination :paginator="$bookings" class="mt-4" />
            @endif
        </x-glass-card>

        <!-- Modal Tambah Booking Manual (Walk-In) -->
        <x-modal name="add-booking" title="Tambah Booking Walk-In">
            <form method="POST" action="{{ route('admin.bookings.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Lapangan</label>
                        <select name="lapangan_id" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                            @foreach ($lapanganAktif as $lap)
                                <option value="{{ $lap->id }}">{{ $lap->nama_lapangan }} (Rp {{ \App\Support\Rupiah::format($lap->harga_per_jam) }}/jam)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ now('Asia/Makassar')->toDateString() }}" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Mulai</label>
                        <input type="time" name="jam_mulai" value="{{ $jamBuka }}" step="1800" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Selesai</label>
                        <input type="time" name="jam_selesai" value="09:00" step="1800" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Pemesan</label>
                        <input type="text" name="nama_pemesan" required minlength="2" maxlength="100" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">No. HP / WA</label>
                        <input type="text" name="no_hp" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Status Pembayaran</label>
                        <select name="status_pembayaran" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                            @foreach (\App\Enums\StatusPembayaran::cases() as $pb)
                                <option value="{{ $pb->value }}">{{ $pb->value }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nominal DP (jika DP)</label>
                        <input type="number" name="nominal_dibayar" min="0" step="1000" value="0" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Catatan</label>
                    <input type="text" name="catatan" maxlength="500" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="$dispatch('close-modal', 'add-booking')" class="rounded-xl border border-chalk-line px-4 py-2 text-sm font-medium">Batal</button>
                    <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan Booking</button>
                </div>
            </form>
        </x-modal>

        <!-- Modal Ubah Booking -->
        <x-modal name="edit-booking" title="Ubah Data Booking">
            <template x-if="editBooking">
                <form method="POST" :action="editBooking.action" class="space-y-4">
                    @csrf @method('PUT')
                    <p class="font-mono text-xs font-semibold text-rattan-gold" x-text="editBooking.kode_booking"></p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" x-show="!editBooking.terminal">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Lapangan</label>
                            <select name="lapangan_id" x-model="editBooking.lapangan_id" :disabled="editBooking.terminal" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                                @foreach ($lapanganAktif as $lap)
                                    <option value="{{ $lap->id }}">{{ $lap->nama_lapangan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Tanggal</label>
                            <input type="date" name="tanggal" x-model="editBooking.tanggal" :disabled="editBooking.terminal" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3" x-show="!editBooking.terminal">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Mulai</label>
                            <input type="time" name="jam_mulai" x-model="editBooking.jam_mulai" :disabled="editBooking.terminal" step="1800" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Jam Selesai</label>
                            <input type="time" name="jam_selesai" x-model="editBooking.jam_selesai" :disabled="editBooking.terminal" step="1800" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" x-show="!editBooking.terminal">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Nama Pemesan</label>
                            <input type="text" name="nama_pemesan" x-model="editBooking.nama_pemesan" :disabled="editBooking.terminal" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">No. HP</label>
                            <input type="text" name="no_hp" x-model="editBooking.no_hp" :disabled="editBooking.terminal" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Catatan</label>
                        <input type="text" name="catatan" x-model="editBooking.catatan" maxlength="500" class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="$dispatch('close-modal', 'edit-booking')" class="rounded-xl border border-chalk-line px-4 py-2 text-sm font-medium">Batal</button>
                        <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Simpan Perubahan</button>
                    </div>
                </form>
            </template>
        </x-modal>
    </div>
@endsection
