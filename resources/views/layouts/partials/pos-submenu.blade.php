<a
    href="{{ route('admin.pos.index', ['tab' => 'kasir']) }}"
    class="flex items-center gap-2 rounded-lg px-3 py-2 transition {{ $isPosRoute && $activeTab === 'kasir' ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/75 hover:bg-white/10 hover:text-shuttle-cream' }}"
>
    <span class="h-1.5 w-1.5 rounded-full {{ $isPosRoute && $activeTab === 'kasir' ? 'bg-smash-lime' : 'bg-shuttle-cream/40' }}"></span>
    <span>Kasir</span>
</a>

<a
    href="{{ route('admin.pos.index', ['tab' => 'riwayat']) }}"
    class="flex items-center gap-2 rounded-lg px-3 py-2 transition {{ $isPosRoute && $activeTab === 'riwayat' ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/75 hover:bg-white/10 hover:text-shuttle-cream' }}"
>
    <span class="h-1.5 w-1.5 rounded-full {{ $isPosRoute && $activeTab === 'riwayat' ? 'bg-smash-lime' : 'bg-shuttle-cream/40' }}"></span>
    <span>Riwayat Transaksi</span>
</a>

@can('manage-products')
    <a
        href="{{ route('admin.pos.index', ['tab' => 'inventaris']) }}"
        class="flex items-center gap-2 rounded-lg px-3 py-2 transition {{ $isPosRoute && $activeTab === 'inventaris' ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/75 hover:bg-white/10 hover:text-shuttle-cream' }}"
    >
        <span class="h-1.5 w-1.5 rounded-full {{ $isPosRoute && $activeTab === 'inventaris' ? 'bg-smash-lime' : 'bg-shuttle-cream/40' }}"></span>
        <span>Inventaris Produk</span>
    </a>
@endcan
