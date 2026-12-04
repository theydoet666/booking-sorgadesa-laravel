<div class="space-y-4">
    <x-glass-card>
        <form method="GET" action="{{ route('admin.settings.index') }}" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="tab" value="log">
            <div>
                <label class="block text-[11px] font-semibold uppercase text-net-charcoal/70 mb-1">Pengguna</label>
                <select name="pengguna" onchange="this.form.submit()" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach ($logUsers as $u)
                        <option value="{{ $u }}" @selected(request('pengguna') === $u)>{{ $u }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase text-net-charcoal/70 mb-1">Kategori</label>
                <select name="kategori" onchange="this.form.submit()" class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach (\App\Enums\LogKategori::cases() as $lk)
                        <option value="{{ $lk->value }}" @selected(request('kategori') === $lk->value)>{{ $lk->value }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase text-net-charcoal/70 mb-1">Cari</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Aksi atau detail..." class="rounded-xl border border-chalk-line bg-white px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-xs font-semibold text-shuttle-cream">Filter</button>
        </form>
    </x-glass-card>

    <x-glass-card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-chalk-line text-xs uppercase tracking-wider text-net-charcoal/65">
                        <th class="py-2.5 pr-4">Waktu</th>
                        <th class="py-2.5 pr-4">Pengguna</th>
                        <th class="py-2.5 pr-4">Kategori</th>
                        <th class="py-2.5 pr-4">Aksi</th>
                        <th class="py-2.5">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-chalk-line/70">
                    @foreach ($logs as $log)
                        <tr>
                            <td class="py-2.5 pr-4 font-mono text-xs whitespace-nowrap">{{ $log->created_at?->timezone('Asia/Makassar')->format('Y-m-d H:i:s') }}</td>
                            <td class="py-2.5 pr-4 font-semibold whitespace-nowrap">{{ $log->user_nama }}</td>
                            <td class="py-2.5 pr-4 whitespace-nowrap"><x-badge variant="gold">{{ $log->kategori->value }}</x-badge></td>
                            <td class="py-2.5 pr-4 font-medium">{{ $log->aksi }}</td>
                            <td class="py-2.5 text-xs text-net-charcoal/75">{{ $log->detail }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$logs" :show-per-page="false" class="mt-4" />
    </x-glass-card>
</div>
