<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $settings['nama_desa'] }} — Booking Lapangan Badminton Online</title>
    <meta name="description" content="{{ $settings['hero_desc'] }}">
    <link rel="canonical" href="{{ url('/') }}">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $settings['nama_desa'] }} — Booking Lapangan Badminton">
    <meta property="og:description" content="{{ $settings['hero_desc'] }}">
    <meta property="og:url" content="{{ url('/') }}">
    @if (!empty($settings['hero_bg_image']))
        <meta property="og:image" content="{{ $settings['hero_bg_image'] }}">
    @endif

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $settings['nama_desa'] }}">
    <meta name="twitter:description" content="{{ $settings['hero_desc'] }}">

    <!-- Favicon -->
    @if (!empty($settings['logo_url']))
        <link rel="icon" href="{{ $settings['logo_url'] }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=IBM+Plex+Mono:wght@400;600&family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">

    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/css/landing.css', 'resources/js/app.js'])

    <script type="application/ld+json">@json($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
</head>
<body class="nb min-h-screen antialiased pb-24 md:pb-0">
    <!-- Navbar -->
    <header class="sticky top-0 z-40 border-b-[3px] border-[var(--nb-ink)] bg-[var(--nb-paper)]">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="#beranda" class="flex min-w-0 items-center gap-2.5">
                @if (!empty($settings['logo_url']))
                    <img src="{{ $settings['logo_url'] }}" alt="Logo {{ $settings['nama_desa'] }}" class="h-9 w-9 border-[3px] border-[var(--nb-ink)] object-cover">
                @else
                    <div class="flex h-9 w-9 items-center justify-center border-[3px] border-[var(--nb-ink)] bg-[var(--nb-ink)] font-mono text-sm font-bold text-[var(--nb-lime)]">SD</div>
                @endif
                <span class="nb-display truncate text-sm uppercase sm:text-base">{{ $settings['nama_desa'] }}</span>
            </a>

            <nav class="hidden items-center gap-6 font-mono text-[11px] font-bold uppercase tracking-[0.14em] md:flex">
                <a href="#lapangan" class="border-b-2 border-transparent pb-0.5 hover:border-[var(--nb-ink)]">Lapangan</a>
                <a href="#jadwal" class="border-b-2 border-transparent pb-0.5 hover:border-[var(--nb-ink)]">Jadwal</a>
                <a href="#galeri" class="border-b-2 border-transparent pb-0.5 hover:border-[var(--nb-ink)]">Galeri</a>
                <a href="#testimoni" class="border-b-2 border-transparent pb-0.5 hover:border-[var(--nb-ink)]">Testimoni</a>
                <a href="#kontak" class="border-b-2 border-transparent pb-0.5 hover:border-[var(--nb-ink)]">Kontak</a>
            </nav>

            <div class="flex items-center gap-2">
                <button type="button" x-data @click="$dispatch('open-booking', {})" class="nb-btn nb-btn--lime nb-btn--sm">
                    <i data-lucide="calendar-plus" class="h-3.5 w-3.5"></i>
                    <span>Pesan</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Hero -->
    <section id="beranda" class="relative overflow-hidden bg-[var(--nb-paper)]">
        <div class="nb-court-lines pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-12 top-8 hidden h-44 w-44 rotate-12 border-[3px] border-[var(--nb-ink)] bg-[var(--nb-pink)] lg:block" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-7">
                    <span class="nb-sticker -rotate-2 bg-[var(--nb-lime)]">{{ $settings['hero_badge'] }}</span>

                    <h1 class="mt-6 text-[2.5rem] uppercase leading-[0.92] sm:text-6xl lg:text-7xl">
                        {{ $settings['hero_title'] }}
                    </h1>

                    <p class="mt-5 max-w-xl text-sm font-medium leading-relaxed sm:text-base">
                        {{ $settings['hero_desc'] }}
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <button type="button" x-data @click="$dispatch('open-booking', {})" class="nb-btn nb-btn--ink nb-btn--lg">
                            <i data-lucide="calendar-plus" class="h-4 w-4"></i>
                            <span>Pesan Lapangan</span>
                        </button>
                        <a href="#jadwal" class="nb-btn nb-btn--ghost nb-btn--lg">
                            Lihat Jadwal Kosong
                        </a>
                    </div>
                </div>

                @php
                    $minPrice = $lapanganAktif->min('harga_per_jam') ?? 50000;
                @endphp
                <div class="lg:col-span-5">
                    <div class="nb-frame nb-frame--lg bg-white">
                        @if (!empty($settings['hero_bg_image']))
                            <div class="border-b-[3px] border-[var(--nb-ink)]">
                                <img src="{{ $settings['hero_bg_image'] }}" alt="{{ $settings['nama_desa'] }}" class="h-40 w-full object-cover">
                            </div>
                        @endif
                        <div class="p-5">
                            <div class="flex items-center justify-between gap-3">
                                <span class="nb-display text-sm uppercase">Papan Info</span>
                                <span class="nb-badge nb-badge--success">Live</span>
                            </div>

                            <div class="mt-4">
                                <div class="flex items-baseline justify-between gap-3 pb-3">
                                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.14em]">Fasilitas</span>
                                    <span class="nb-display text-lg">{{ $lapanganAktif->count() }} Lapangan</span>
                                </div>
                                <div class="flex items-baseline justify-between gap-3 border-t-[3px] border-[var(--nb-ink)] py-3">
                                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.14em]">Operasional</span>
                                    <span class="font-mono text-sm font-bold">{{ $settings['jam_operasional'] }}</span>
                                </div>
                                <div class="flex items-baseline justify-between gap-3 border-t-[3px] border-[var(--nb-ink)] py-3">
                                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.14em]">Mulai</span>
                                    <span class="font-mono text-sm font-bold">Rp {{ \App\Support\Rupiah::format($minPrice) }}<span class="text-[10px] font-normal">/jam</span></span>
                                </div>
                            </div>

                            <p class="border-t-[3px] border-[var(--nb-ink)] pt-3 font-mono text-[10px] font-bold uppercase leading-relaxed tracking-[0.12em]">
                                {{ $settings['hero_sub_title'] }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Marquee -->
    <div class="nb-marquee" aria-hidden="true">
        <div class="nb-marquee__track">
            @for ($i = 0; $i < 2; $i++)
                <span>{{ $settings['nama_desa'] }} • Main • Smash • Booking Online •</span>
                <span>Lapangan Badminton • {{ $settings['jam_operasional'] }} •</span>
            @endfor
        </div>
    </div>

    <!-- Lapangan Section -->
    <section id="lapangan" class="scroll-mt-20 py-12 sm:py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-8">
                <span class="nb-badge nb-badge--danger">{{ $settings['court_badge'] }}</span>
                <h2 class="mt-3 text-3xl uppercase sm:text-5xl">{{ $settings['court_title'] }}</h2>
                <p class="mt-3 font-mono text-[11px] font-bold uppercase tracking-[0.14em]">Pilih lapangan → cek jadwal → pesan</p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($lapangan as $lap)
                    <div class="nb-card nb-card--lift flex flex-col justify-between gap-5 p-5">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="border-2 border-[var(--nb-ink)] bg-[var(--nb-paper)] px-2 py-0.5 font-mono text-[11px] font-bold">{{ $lap->kode_lapangan }}</span>
                                <x-nb-badge :variant="$lap->status->value">{{ $lap->status->value }}</x-nb-badge>
                            </div>
                            <h3 class="mt-4 text-xl uppercase">{{ $lap->nama_lapangan }}</h3>
                            @if ($lap->keterangan)
                                <p class="mt-2 text-xs font-medium leading-relaxed">{{ $lap->keterangan }}</p>
                            @endif
                        </div>

                        <div class="flex items-end justify-between gap-3 border-t-[3px] border-[var(--nb-ink)] pt-4">
                            <div>
                                <p class="font-mono text-[10px] font-bold uppercase tracking-[0.12em]">Tarif / jam</p>
                                <p class="mt-1 font-mono text-lg font-bold">
                                    <x-currency :amount="$lap->harga_per_jam" />
                                </p>
                            </div>
                            @if ($lap->status === \App\Enums\StatusLapangan::Aktif)
                                <button type="button" x-data @click="$dispatch('open-booking', { lapangan_id: {{ $lap->id }} })" class="nb-btn nb-btn--lime nb-btn--sm">
                                    <span>Pesan</span>
                                    <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-full">
                        <x-nb-empty-state icon="layout-grid" title="Belum ada lapangan tersedia" />
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Jadwal Grid Section -->
    @include('landing.partials.scoreboard-grid')

    <!-- Galeri Section -->
    <section id="galeri" class="scroll-mt-20 border-t-[3px] border-[var(--nb-ink)] py-12 sm:py-16" x-data="{ lightbox: null }">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="nb-badge nb-badge--gold">{{ $settings['gallery_badge'] }}</span>
                    <h2 class="mt-3 text-3xl uppercase sm:text-5xl">{{ $settings['gallery_title'] }}</h2>
                </div>
                <p class="font-mono text-[11px] font-bold uppercase tracking-[0.14em]">Klik foto untuk memperbesar</p>
            </div>

            @if ($galeri->isNotEmpty())
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    @foreach ($galeri as $foto)
                        <button
                            type="button"
                            @click="lightbox = { url: @js($foto->url_foto), judul: @js($foto->judul ?? 'Galeri Sorga Desa Belega') }"
                            class="group relative aspect-[4/3] overflow-hidden border-[3px] border-[var(--nb-ink)] bg-white text-left shadow-[6px_6px_0_var(--nb-ink)] transition duration-150 hover:-translate-x-0.5 hover:-translate-y-0.5 hover:shadow-[8px_8px_0_var(--nb-ink)]"
                        >
                            <img src="{{ $foto->url_foto }}" alt="{{ $foto->judul ?? 'Galeri Sorga Desa Belega' }}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                            @if ($foto->judul)
                                <div class="absolute inset-x-0 bottom-0 border-t-[3px] border-[var(--nb-ink)] bg-[var(--nb-paper)] p-2">
                                    <p class="truncate font-mono text-[10px] font-bold uppercase tracking-[0.08em]">{{ $foto->judul }}</p>
                                </div>
                            @endif
                        </button>
                    @endforeach
                </div>
            @else
                <x-nb-empty-state icon="image" title="Galeri foto belum tersedia" />
            @endif
        </div>

        <div x-show="lightbox" x-cloak @click="lightbox = null" @keydown.escape.window="lightbox = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
            <div class="relative w-full max-w-3xl border-[3px] border-[var(--nb-ink)] bg-[var(--nb-paper)] p-2 shadow-[10px_10px_0_var(--nb-lime)]" @click.stop>
                <img :src="lightbox?.url" :alt="lightbox?.judul" class="max-h-[72vh] w-full object-contain">
                <div class="mt-2 flex items-center justify-between gap-3 border-t-[3px] border-[var(--nb-ink)] pt-2">
                    <p class="truncate font-mono text-xs font-bold uppercase" x-text="lightbox?.judul"></p>
                    <button type="button" @click="lightbox = null" class="nb-btn nb-btn--sm nb-btn--ink">Tutup</button>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimoni Section -->
    <section id="testimoni" class="scroll-mt-20 border-t-[3px] border-[var(--nb-ink)] bg-[var(--nb-paper)] py-12 sm:py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6" x-data="{ offset: 0, total: {{ $testimoni->count() }} }">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="nb-badge nb-badge--pending">{{ $settings['testimonial_badge'] }}</span>
                    <h2 class="mt-3 text-3xl uppercase sm:text-5xl">{{ $settings['testimonial_title'] }}</h2>
                </div>
                @if ($testimoni->count() > 2)
                    <div class="flex items-center gap-2">
                        <button type="button" @click="offset = (offset - 1 + total) % total" class="nb-icon-btn" aria-label="Testimoni sebelumnya">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                        </button>
                        <button type="button" @click="offset = (offset + 1) % total" class="nb-icon-btn" aria-label="Testimoni berikutnya">
                            <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        </button>
                    </div>
                @endif
            </div>

            @if ($testimoni->isNotEmpty())
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($testimoni as $item)
                        <div class="nb-card relative flex flex-col justify-between gap-4 p-5 pt-7">
                            <span class="absolute -top-4 left-4 flex h-9 w-9 items-center justify-center border-[3px] border-[var(--nb-ink)] bg-[var(--nb-pink)] shadow-[3px_3px_0_var(--nb-ink)]">
                                <span class="nb-display text-lg leading-none">&ldquo;</span>
                            </span>
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.12em]">Review</span>
                                    <x-nb-badge variant="gold">{{ $item->platform->value }}</x-nb-badge>
                                </div>
                                <p class="mt-3 text-sm font-medium leading-relaxed">{{ $item->komentar }}</p>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-t-[3px] border-[var(--nb-ink)] pt-3">
                                <div class="flex min-w-0 items-center gap-2">
                                    @if ($item->avatar_url)
                                        <img src="{{ $item->avatar_url }}" alt="{{ $item->nama }}" class="h-7 w-7 border-2 border-[var(--nb-ink)] object-cover">
                                    @else
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center border-2 border-[var(--nb-ink)] bg-[var(--nb-lime)] font-mono text-xs font-bold">
                                            {{ mb_substr($item->nama, 0, 1) }}
                                        </div>
                                    @endif
                                    <span class="truncate font-mono text-[11px] font-bold uppercase">{{ $item->nama }}</span>
                                </div>
                                <div class="shrink-0 text-[var(--nb-orange)]">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <span class="{{ $i <= $item->rating ? 'opacity-100' : 'opacity-25' }}">★</span>
                                    @endfor
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($testimoni->count() > 1)
                    <div class="mt-7 flex justify-center gap-2">
                        @foreach ($testimoni as $idx => $t)
                            <button
                                type="button"
                                @click="offset = {{ $idx }}"
                                :class="offset === {{ $idx }} ? 'w-8 bg-[var(--nb-ink)]' : 'w-4 bg-white'"
                                class="h-3 border-2 border-[var(--nb-ink)] transition-all"
                                aria-label="Slide {{ $idx + 1 }}"
                            ></button>
                        @endforeach
                    </div>
                @endif
            @else
                <x-nb-empty-state icon="message-square" title="Belum ada testimoni" />
            @endif
        </div>
    </section>

    <!-- Kontak & Peta Section -->
    <section id="kontak" class="scroll-mt-20 border-t-[3px] border-[var(--nb-ink)] py-12 sm:py-16">
        <div class="mx-auto grid max-w-6xl grid-cols-1 items-stretch gap-6 px-4 sm:px-6 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <div class="nb-frame flex h-full flex-col justify-between gap-6 p-6">
                    <div class="space-y-4">
                        <span class="nb-badge nb-badge--danger">{{ $settings['contact_badge'] }}</span>
                        <h2 class="text-2xl uppercase sm:text-3xl">{{ $settings['contact_title'] }}</h2>
                        <p class="text-sm font-medium leading-relaxed">{{ $settings['contact_desc'] }}</p>

                        <div class="space-y-3 pt-2 text-sm font-medium">
                            <p class="flex items-start gap-2.5">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center border-2 border-[var(--nb-ink)] bg-[var(--nb-lime)]">
                                    <i data-lucide="map-pin" class="h-3.5 w-3.5"></i>
                                </span>
                                <span>{{ $settings['alamat'] }}</span>
                            </p>
                            <p class="flex items-center gap-2.5">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center border-2 border-[var(--nb-ink)] bg-[var(--nb-lime)]">
                                    <i data-lucide="clock" class="h-3.5 w-3.5"></i>
                                </span>
                                <span class="font-mono text-xs font-bold">{{ $settings['jam_operasional'] }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <a
                            href="https://wa.me/{{ $waAdmin }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="nb-btn nb-btn--green w-full"
                        >
                            <i data-lucide="message-circle" class="h-4 w-4"></i>
                            <span>Chat WhatsApp Admin</span>
                        </a>

                        <div class="flex items-center gap-3 border-t-[3px] border-[var(--nb-ink)] pt-4">
                            <span class="font-mono text-[10px] font-bold uppercase tracking-[0.12em]">Ikuti kami</span>
                            <a href="{{ $settings['sosmed_instagram'] }}" target="_blank" rel="noopener noreferrer" class="nb-icon-btn" aria-label="Instagram">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true" focusable="false">
                                    <rect width="20" height="20" x="2" y="2" rx="5" ry="5"/>
                                    <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                                    <line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>
                                </svg>
                            </a>
                            <a href="{{ $settings['sosmed_facebook'] }}" target="_blank" rel="noopener noreferrer" class="nb-icon-btn" aria-label="Facebook">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true" focusable="false">
                                    <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                                </svg>
                            </a>
                            <a href="{{ $settings['sosmed_google_maps'] }}" target="_blank" rel="noopener noreferrer" class="nb-icon-btn" aria-label="Google Maps">
                                <i data-lucide="map" class="h-4 w-4"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7">
                <div class="nb-frame h-full min-h-[320px] overflow-hidden bg-white">
                    <iframe
                        src="{{ $settings['google_maps_iframe'] }}"
                        title="Lokasi {{ $settings['nama_desa'] }}"
                        class="h-full min-h-[320px] w-full border-0"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="border-t-[3px] border-[var(--nb-ink)] bg-[var(--nb-ink)] text-[var(--nb-paper)]">
        <div class="mx-auto flex max-w-6xl flex-col items-center gap-2 px-4 py-6 text-center font-mono text-[11px] font-bold uppercase tracking-[0.12em] sm:flex-row sm:justify-between sm:px-6 sm:text-left">
            <p>&copy; {{ now('Asia/Makassar')->year }} {{ $settings['nama_desa'] }}</p>
            <div class="flex items-center gap-4">
                <p>Seluruh hak cipta dilindungi</p>
                <a
                    href="{{ route('login') }}"
                    class="inline-flex items-center justify-center opacity-50 transition-opacity hover:opacity-100 focus-visible:opacity-100"
                    aria-label="Login staf"
                    title="Login staf"
                >
                    <i data-lucide="lock" class="h-4 w-4"></i>
                </a>
            </div>
        </div>
    </footer>

    @include('landing.partials.bottom-tab-bar')
    @include('landing.partials.booking-modal')

    <script>
        const ID_DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const ID_DAYS_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        const ID_MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const ID_MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        function formatIndonesianDate(ymd) {
            if (!ymd) return '';
            const [y, m, d] = ymd.split('-').map(Number);
            const dt = new Date(Date.UTC(y, m - 1, d));
            return `${ID_DAYS[dt.getUTCDay()]}, ${d} ${ID_MONTHS[m - 1]} ${y}`;
        }

        function toMin(hhmm) {
            const [h, m] = hhmm.split(':').map(Number);
            return h * 60 + m;
        }

        function toHhmm(min) {
            const h = String(Math.floor(min / 60)).padStart(2, '0');
            const m = String(min % 60).padStart(2, '0');
            return `${h}:${m}`;
        }

        function formatRp(val) {
            return 'Rp ' + Math.round(Number(val || 0)).toLocaleString('id-ID');
        }

        function formatShortRp(val) {
            const k = Math.round(Number(val || 0) / 1000);
            return k + 'rb';
        }

        function nowWitaInfo() {
            const parts = new Intl.DateTimeFormat('en-CA', {
                timeZone: 'Asia/Makassar',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false,
            }).formatToParts(new Date());
            const map = Object.fromEntries(parts.map(p => [p.type, p.value]));
            return {
                date: `${map.year}-${map.month}-${map.day}`,
                minutes: Number(map.hour) * 60 + Number(map.minute),
            };
        }

        function scoreboardGrid(cfg) {
            return {
                selectedDate: cfg.initialDate,
                jamBuka: cfg.jamBuka,
                jamTutup: cfg.jamTutup,
                courts: [],
                bookings: [],
                closedIds: [],
                loading: false,
                errorMessage: '',
                timer: null,
                get quickDates() {
                    const out = [];
                    const [y, m, d] = cfg.initialDate.split('-').map(Number);
                    for (let i = 0; i < 7; i++) {
                        const dt = new Date(Date.UTC(y, m - 1, d + i));
                        const ymd = dt.toISOString().slice(0, 10);
                        let label = `${ID_DAYS_SHORT[dt.getUTCDay()]}, ${dt.getUTCDate()} ${ID_MONTHS_SHORT[dt.getUTCMonth()]}`;
                        if (i === 0) label = 'Hari Ini';
                        if (i === 1) label = 'Besok';
                        out.push({ ymd, label });
                    }
                    return out;
                },
                get formattedDateTitle() {
                    return formatIndonesianDate(this.selectedDate);
                },
                get slots() {
                    const out = [];
                    const start = toMin(this.jamBuka);
                    const end = toMin(this.jamTutup);
                    for (let m = start; m < end; m += 30) {
                        out.push(toHhmm(m));
                    }
                    return out;
                },
                init() {
                    this.fetchSchedule();
                    this.timer = setInterval(() => {
                        if (document.visibilityState === 'visible') {
                            this.fetchSchedule();
                        }
                    }, 60000);
                    window.addEventListener('booking-created', () => this.fetchSchedule());
                },
                selectDate(ymd) {
                    this.selectedDate = ymd;
                    this.fetchSchedule();
                },
                shiftDate(delta) {
                    const [y, m, d] = this.selectedDate.split('-').map(Number);
                    const dt = new Date(Date.UTC(y, m - 1, d + delta));
                    this.selectedDate = dt.toISOString().slice(0, 10);
                    this.fetchSchedule();
                },
                async fetchSchedule() {
                    this.loading = true;
                    this.errorMessage = '';
                    try {
                        const res = await fetch(`${cfg.apiUrl}?tanggal=${encodeURIComponent(this.selectedDate)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) throw new Error('Gagal memuat jadwal lapangan.');
                        const data = await res.json();
                        this.jamBuka = data.jam_buka || this.jamBuka;
                        this.jamTutup = data.jam_tutup || this.jamTutup;
                        this.courts = data.lapangan || [];
                        this.closedIds = data.tutup || [];
                        this.bookings = data.booking || [];
                    } catch (e) {
                        this.errorMessage = e.message || 'Gagal memuat jadwal.';
                    } finally {
                        this.loading = false;
                    }
                },
                availableCount(lapId) {
                    return this.slots.filter(s => this.cellStatus(lapId, s) === 'Tersedia').length;
                },
                cellStatus(lapId, slot) {
                    if (this.closedIds.includes(lapId)) return 'Tutup';
                    const slotMin = toMin(slot);
                    const hit = this.bookings.find(b =>
                        b.lapangan_id === lapId &&
                        toMin(b.jam_mulai) <= slotMin &&
                        slotMin < toMin(b.jam_selesai)
                    );
                    if (hit) {
                        return hit.status_booking === 'Pending' ? 'Pending' : 'Terisi';
                    }
                    const now = nowWitaInfo();
                    if (this.selectedDate < now.date || (this.selectedDate === now.date && slotMin <= now.minutes)) {
                        return 'Lewat';
                    }
                    return 'Tersedia';
                },
                openBooking(lapId, slot) {
                    window.dispatchEvent(new CustomEvent('open-booking', {
                        detail: { lapangan_id: lapId, tanggal: this.selectedDate, jam_mulai: slot },
                    }));
                },
            };
        }

        function bookingModal(cfg) {
            return {
                isOpen: false,
                step: 1,
                courts: cfg.courts,
                todayWita: cfg.todayWita,
                maxDateWita: cfg.maxDateWita,
                payTab: 'transfer',
                copied: false,
                submitting: false,
                cooldown: 0,
                cooldownTimer: null,
                errorMsg: '',
                successData: null,
                waConfirmed: false,
                form: {
                    lapangan_id: cfg.courts[0]?.id || '',
                    tanggal: cfg.todayWita,
                    jam_mulai: cfg.jamBuka,
                    jam_selesai: toHhmm(toMin(cfg.jamBuka) + 60),
                    nama_pemesan: '',
                    no_hp: '',
                    catatan: '',
                },
                get selectedCourtName() {
                    const c = this.courts.find(c => Number(c.id) === Number(this.form.lapangan_id));
                    return c ? c.nama : 'Lapangan';
                },
                get startTimeOptions() {
                    const out = [];
                    const start = toMin(cfg.jamBuka);
                    const end = toMin(cfg.jamTutup) - 30;
                    for (let m = start; m <= end; m += 30) out.push(toHhmm(m));
                    return out;
                },
                get endTimePillOptions() {
                    const out = [];
                    const startMin = toMin(this.form.jam_mulai);
                    const end = toMin(cfg.jamTutup);
                    for (let m = startMin + 30; m <= end; m += 30) {
                        const dur = (m - startMin) / 60;
                        const time = toHhmm(m);
                        out.push({ time, label: `${time} (${dur}j)` });
                    }
                    return out;
                },
                get liveTotal() {
                    const court = this.courts.find(c => Number(c.id) === Number(this.form.lapangan_id));
                    if (!court) return 0;
                    const dur = (toMin(this.form.jam_selesai) - toMin(this.form.jam_mulai)) / 60;
                    return Math.max(0, dur * court.harga_per_jam);
                },
                get durationText() {
                    const dur = (toMin(this.form.jam_selesai) - toMin(this.form.jam_mulai)) / 60;
                    return dur > 0 ? `${dur} jam` : 'Pilih jam selesai';
                },
                openWith(detail = {}) {
                    this.step = 1;
                    this.successData = null;
                    this.waConfirmed = false;
                    this.errorMsg = '';
                    this.form.lapangan_id = detail.lapangan_id || this.courts[0]?.id || '';
                    this.form.tanggal = detail.tanggal || this.todayWita;
                    this.form.jam_mulai = detail.jam_mulai || cfg.jamBuka;
                    this.syncEndTime();
                    this.isOpen = true;
                    this.$nextTick(() => window.initLucideIcons?.());
                },
                close() {
                    // Setelah booking berhasil, wajib konfirmasi via WhatsApp
                    // sebelum pelanggan dapat menutup layar ini.
                    if (this.successData && !this.waConfirmed) {
                        return;
                    }

                    this.isOpen = false;
                },
                showError(message, field = null) {
                    this.errorMsg = message;
                    this.$nextTick(() => {
                        this.$el.querySelector('[data-booking-error]')?.scrollIntoView({
                            block: 'center',
                            behavior: 'smooth',
                        });
                        if (field) {
                            this.focusField(field);
                        }
                    });
                },
                focusField(field) {
                    const el = this.$el.querySelector(`[data-booking-field="${field}"]`);
                    if (!el) {
                        return;
                    }
                    // Tunggu sampai elemen benar-benar terlihat (x-show selesai dirender).
                    const attempt = (remaining) => {
                        if (el.offsetParent !== null) {
                            el.focus({ preventScroll: true });
                        } else if (remaining > 0) {
                            requestAnimationFrame(() => attempt(remaining - 1));
                        }
                    };
                    attempt(5);
                },
                validateStep1() {
                    const f = this.form;
                    f.nama_pemesan = String(f.nama_pemesan || '').trim();
                    f.no_hp = String(f.no_hp || '').trim();

                    let message = '';
                    let field = null;
                    if (!f.lapangan_id) {
                        message = 'Silakan pilih lapangan terlebih dahulu.';
                        field = 'lapangan_id';
                    } else if (!f.tanggal) {
                        message = 'Silakan pilih tanggal bermain.';
                        field = 'tanggal';
                    } else if (!f.jam_mulai) {
                        message = 'Silakan pilih jam mulai.';
                        field = 'jam_mulai';
                    } else if (!f.jam_selesai || toMin(f.jam_selesai) <= toMin(f.jam_mulai)) {
                        message = 'Jam selesai harus lebih lambat dari jam mulai.';
                        field = 'jam_mulai';
                    } else if (f.nama_pemesan.length < 2) {
                        message = 'Nama lengkap minimal 2 karakter.';
                        field = 'nama_pemesan';
                    } else if (!/^[0-9+]{9,15}$/.test(f.no_hp)) {
                        message = 'Nomor WhatsApp harus 9–15 digit angka (boleh diawali +).';
                        field = 'no_hp';
                    }

                    if (message !== '') {
                        this.step = 1;
                        this.showError(message, field);
                        return false;
                    }

                    this.errorMsg = '';
                    return true;
                },
                goToStep2() {
                    if (this.validateStep1()) {
                        this.step = 2;
                    }
                },
                syncEndTime() {
                    const minEnd = toMin(this.form.jam_mulai) + 30;
                    const maxEnd = toMin(cfg.jamTutup);
                    const curEnd = toMin(this.form.jam_selesai);
                    if (curEnd < minEnd || curEnd > maxEnd) {
                        this.form.jam_selesai = toHhmm(Math.min(minEnd + 30, maxEnd));
                    }
                },
                async copyRekening(text) {
                    try {
                        await navigator.clipboard.writeText(text);
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2000);
                    } catch {}
                },
                startCooldown(seconds = 15) {
                    this.cooldown = seconds;
                    clearInterval(this.cooldownTimer);
                    this.cooldownTimer = setInterval(() => {
                        this.cooldown = Math.max(0, this.cooldown - 1);
                        if (this.cooldown === 0) clearInterval(this.cooldownTimer);
                    }, 1000);
                },
                async submit() {
                    if (!this.validateStep1()) {
                        return;
                    }

                    this.errorMsg = '';
                    this.submitting = true;
                    try {
                        const res = await fetch(cfg.postUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': cfg.csrfToken,
                            },
                            body: JSON.stringify(this.form),
                        });
                        const data = await res.json();
                        if (res.status === 201) {
                            this.successData = data;
                            this.waConfirmed = false;
                            this.startCooldown(15);
                            window.dispatchEvent(new CustomEvent('booking-created'));
                            this.$nextTick(() => window.initLucideIcons?.());
                            return;
                        }
                        if (res.status === 409) {
                            this.errorMsg = data.message || 'Slot sudah terisi.';
                            window.dispatchEvent(new CustomEvent('booking-created'));
                            return;
                        }
                        if (res.status === 429) {
                            const retry = Number(res.headers.get('Retry-After') || 15);
                            this.startCooldown(retry);
                            this.errorMsg = data.message || 'Harap tunggu sebentar sebelum memesan lagi.';
                            return;
                        }
                        const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                        this.errorMsg = firstErr || data.message || 'Terjadi kesalahan saat memproses booking.';
                    } catch {
                        this.errorMsg = 'Koneksi terputus. Silakan coba lagi.';
                    } finally {
                        this.submitting = false;
                    }
                },
            };
        }
    </script>
</body>
</html>
