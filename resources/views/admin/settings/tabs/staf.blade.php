<div class="space-y-4">
    <div class="flex justify-end">
        <button type="button" @click="$dispatch('open-modal', 'add-staf')" class="rounded-xl bg-rattan-gold px-4 py-2 text-xs font-semibold text-white">+ Tambah Staf</button>
    </div>

    <x-glass-card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                        <th class="py-2.5 pr-4">Kode</th>
                        <th class="py-2.5 pr-4">Nama &amp; Username</th>
                        <th class="py-2.5 pr-4">Peran</th>
                        <th class="py-2.5 pr-4">Status</th>
                        <th class="py-2.5 pr-4">Wajib Ganti Sandi</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-chalk-line/70">
                    @foreach ($stafs as $staf)
                        <tr>
                            <td class="py-3 pr-4 font-mono text-xs font-semibold text-court-green">{{ $staf->kode_user }}</td>
                            <td class="py-3 pr-4">
                                <p class="font-semibold">{{ $staf->nama }}</p>
                                <p class="font-mono text-xs text-net-charcoal/65">{{ $staf->username }}</p>
                            </td>
                            <td class="py-3 pr-4"><x-badge variant="gold">{{ $staf->role->value }}</x-badge></td>
                            <td class="py-3 pr-4"><x-badge :variant="$staf->status->value">{{ $staf->status->value }}</x-badge></td>
                            <td class="py-3 pr-4 text-xs">{{ $staf->must_change_password ? 'Ya' : 'Tidak' }}</td>
                            <td class="py-3 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-1">
                                    <form method="POST" action="{{ route('admin.settings.staf.status', $staf) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-chalk-line bg-white px-2.5 py-1 text-[11px] font-semibold">
                                            {{ $staf->status === \App\Enums\StatusAkun::Aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.settings.staf.must-change', $staf) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-chalk-line bg-white px-2.5 py-1 text-[11px] font-semibold">Toggle Sandi</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.settings.staf.reset-password', $staf) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-status-pending/20 px-2.5 py-1 text-[11px] font-semibold text-[#9A5B0B]">Reset Sandi</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$stafs" :show-per-page="false" class="mt-4" />
    </x-glass-card>

    <x-modal name="add-staf" title="Tambah Staf Baru">
        <form method="POST" action="{{ route('admin.settings.staf.store') }}" class="space-y-3">
            @csrf
            <input type="text" name="nama" placeholder="Nama lengkap" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
            <input type="text" name="username" placeholder="username (huruf kecil, angka, . _ -)" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm font-mono">
            <select name="role" required class="w-full rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                @foreach (\App\Enums\Role::cases() as $role)
                    <option value="{{ $role->value }}">{{ $role->value }}</option>
                @endforeach
            </select>
            <p class="text-xs text-net-charcoal/70">Kata sandi sementara akan di-generate acak dan ditampilkan satu kali.</p>
            <button type="submit" class="w-full rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream">Buat Akun Staf</button>
        </form>
    </x-modal>
</div>
