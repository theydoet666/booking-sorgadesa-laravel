<nav class="fixed inset-x-0 bottom-0 z-40 border-t-[3px] border-[var(--nb-ink)] bg-[var(--nb-paper)] px-3 py-1.5 md:hidden" aria-label="Navigasi Cepat Mobile">
    <div class="grid grid-cols-5 items-center text-[10px] font-bold uppercase tracking-[0.04em]">
        <a href="#beranda" class="flex flex-col items-center gap-1 py-1">
            <i data-lucide="home" class="h-4 w-4"></i>
            <span>Beranda</span>
        </a>
        <a href="#lapangan" class="flex flex-col items-center gap-1 py-1">
            <i data-lucide="layout-grid" class="h-4 w-4"></i>
            <span>Lapangan</span>
        </a>
        <div class="flex justify-center -mt-7">
            <button
                type="button"
                x-data
                @click="$dispatch('open-booking', {})"
                class="flex h-14 w-14 items-center justify-center border-[3px] border-[var(--nb-ink)] bg-[var(--nb-lime)] shadow-[4px_4px_0_var(--nb-ink)] transition active:translate-x-0.5 active:translate-y-0.5 active:shadow-none"
                aria-label="Pesan Lapangan"
            >
                <i data-lucide="plus" class="h-6 w-6"></i>
            </button>
        </div>
        <a href="#jadwal" class="flex flex-col items-center gap-1 py-1">
            <i data-lucide="calendar-days" class="h-4 w-4"></i>
            <span>Jadwal</span>
        </a>
        <a href="#kontak" class="flex flex-col items-center gap-1 py-1">
            <i data-lucide="map-pin" class="h-4 w-4"></i>
            <span>Kontak</span>
        </a>
    </div>
</nav>
