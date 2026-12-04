<nav class="fixed inset-x-0 bottom-0 z-40 md:hidden border-t border-chalk-line bg-shuttle-cream/95 backdrop-blur-md px-3 py-1.5 shadow-[0_-6px_20px_rgba(27,74,63,0.08)]" aria-label="Navigasi Cepat Mobile">
    <div class="grid grid-cols-5 items-center text-[11px] font-medium text-net-charcoal/80">
        <a href="#beranda" class="flex flex-col items-center gap-0.5 py-1 hover:text-court-green">
            <i data-lucide="home" class="w-4 h-4"></i>
            <span>Beranda</span>
        </a>
        <a href="#lapangan" class="flex flex-col items-center gap-0.5 py-1 hover:text-court-green">
            <i data-lucide="layout-grid" class="w-4 h-4"></i>
            <span>Lapangan</span>
        </a>
        <div class="flex justify-center -mt-6">
            <button
                type="button"
                @click="$dispatch('open-booking', {})"
                class="flex h-13 w-13 items-center justify-center rounded-full bg-court-green text-smash-lime shadow-lg ring-4 ring-shuttle-cream active:scale-95 transition"
                aria-label="Pesan Lapangan"
            >
                <i data-lucide="plus" class="w-6 h-6"></i>
            </button>
        </div>
        <a href="#jadwal" class="flex flex-col items-center gap-0.5 py-1 hover:text-court-green">
            <i data-lucide="calendar-days" class="w-4 h-4"></i>
            <span>Jadwal</span>
        </a>
        <a href="#kontak" class="flex flex-col items-center gap-0.5 py-1 hover:text-court-green">
            <i data-lucide="map-pin" class="w-4 h-4"></i>
            <span>Kontak</span>
        </a>
    </div>
</nav>
