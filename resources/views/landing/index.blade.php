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
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script type="application/ld+json">@json($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
</head>
<body class="min-h-screen bg-shuttle-cream text-net-charcoal antialiased pb-24 md:pb-0">
    <!-- Top Navbar -->
    <header class="sticky top-0 z-40 border-b border-chalk-line/80 bg-shuttle-cream/85 backdrop-blur-md">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="#beranda" class="flex items-center gap-2.5 min-w-0">
                @if (!empty($settings['logo_url']))
                    <img src="{{ $settings['logo_url'] }}" alt="Logo {{ $settings['nama_desa'] }}" class="h-9 w-9 rounded-xl object-cover border border-chalk-line">
                @else
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-court-green text-smash-lime font-serif font-bold text-sm">SD</div>
                @endif
                <span class="font-serif text-lg font-bold text-court-green truncate">{{ $settings['nama_desa'] }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-net-charcoal/80">
                <a href="#lapangan" class="hover:text-court-green transition">Lapangan</a>
                <a href="#jadwal" class="hover:text-court-green transition">Jadwal</a>
                <a href="#galeri" class="hover:text-court-green transition">Galeri</a>
                <a href="#testimoni" class="hover:text-court-green transition">Testimoni</a>
                <a href="#kontak" class="hover:text-court-green transition">Kontak</a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold text-net-charcoal hover:bg-chalk-line transition">
                    <i data-lucide="user" class="w-3.5 h-3.5"></i>
                    <span>Staf</span>
                </a>
                <button type="button" x-data @click="$dispatch('open-booking', {})" class="rounded-xl bg-court-green px-4 py-2 text-xs sm:text-sm font-semibold text-shuttle-cream hover:bg-court-green/90 transition shadow-xs">
                    Pesan Sekarang
                </button>
            </div>
        </div>
    </header>

    <!-- Editorial Resort Club Hero -->
    <section id="beranda" class="relative overflow-hidden bg-court-green text-shuttle-cream">
        @if (!empty($settings['hero_bg_image']))
            <img src="{{ $settings['hero_bg_image'] }}" alt="{{ $settings['nama_desa'] }}" class="absolute inset-0 h-full w-full object-cover opacity-25">
        @endif
        <div class="pointer-events-none absolute inset-0" style="background: radial-gradient(circle at 82% 18%, rgba(201,219,74,0.22), transparent 45%), radial-gradient(circle at 12% 85%, rgba(185,139,78,0.28), transparent 45%);"></div>

        <div class="relative mx-auto max-w-6xl px-4 sm:px-6 pt-14 pb-20 sm:pt-20 sm:pb-24 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7 space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-smash-lime/20 border border-smash-lime/40 px-3.5 py-1 text-xs font-semibold tracking-wider text-smash-lime uppercase">
                        {{ $settings['hero_badge'] }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-[11px] font-medium text-shuttle-cream/90">
                        <span class="h-2 w-2 rounded-full bg-smash-lime animate-pulse"></span>
                        Buka Hari Ini
                    </span>
                </div>

                <h1 class="font-serif text-3xl sm:text-5xl lg:text-[3.25rem] font-bold leading-[1.12] text-shuttle-cream">
                    {{ $settings['hero_title'] }}
                </h1>
                <p class="text-sm sm:text-base text-shuttle-cream/85 max-w-xl leading-relaxed">
                    {{ $settings['hero_desc'] }}
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button type="button" x-data @click="$dispatch('open-booking', {})" class="rounded-xl bg-smash-lime px-6 py-3 text-sm font-bold text-net-charcoal hover:brightness-95 transition inline-flex items-center gap-2 shadow-lg">
                        <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                        <span>Pesan Lapangan</span>
                    </button>
                    <a href="#jadwal" class="rounded-xl border border-white/25 bg-white/10 backdrop-blur-sm px-5 py-3 text-sm font-semibold text-shuttle-cream hover:bg-white/20 transition">
                        Cek Jadwal Kosong
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="rounded-3xl border border-white/15 bg-white/10 backdrop-blur-md p-6 sm:p-7 space-y-4 shadow-2xl">
                    <span class="inline-block rounded-full bg-rattan-gold/30 px-3 py-1 text-[11px] font-semibold tracking-wider text-smash-lime uppercase">
                        {{ $settings['hero_sub_badge'] }}
                    </span>
                    <h2 class="font-serif text-xl sm:text-2xl font-bold text-white">{{ $settings['hero_sub_title'] }}</h2>
                    <div class="space-y-3 text-sm text-shuttle-cream/90 pt-3 border-t border-white/15">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-white/10 text-smash-lime shrink-0">
                                <i data-lucide="clock" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <p class="text-[11px] text-shuttle-cream/65">Jam Operasional</p>
                                <p class="font-mono font-semibold">{{ $settings['jam_operasional'] }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-white/10 text-smash-lime shrink-0 mt-0.5">
                                <i data-lucide="map-pin" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <p class="text-[11px] text-shuttle-cream/65">Lokasi GOR</p>
                                <p class="leading-snug">{{ $settings['alamat'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Floating Quick-Booking Bar -->
    <div class="relative z-20 mx-auto max-w-5xl px-4 sm:px-6 -mt-8" x-data="{ qDate: @js($todayWita), qCourt: @js($lapanganAktif->first()?->id ?? '') }">
        <div class="rounded-2xl border border-chalk-line bg-white/90 backdrop-blur-md p-3 sm:p-4 shadow-xl grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4">
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/65 mb-1">Tanggal Bermain</label>
                <input type="date" x-model="qDate" min="{{ $todayWita }}" @if ($maxDateWita !== '') max="{{ $maxDateWita }}" @endif class="w-full rounded-xl border border-chalk-line bg-shuttle-cream/60 px-3 py-2 text-sm font-mono focus:border-court-green focus:outline-none">
            </div>
            <div class="sm:col-span-5">
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-net-charcoal/65 mb-1">Pilih Lapangan</label>
                <select x-model="qCourt" class="w-full rounded-xl border border-chalk-line bg-shuttle-cream/60 px-3 py-2 text-sm focus:border-court-green focus:outline-none">
                    @foreach ($lapanganAktif as $lap)
                        <option value="{{ $lap->id }}">{{ $lap->nama_lapangan }} — Rp {{ \App\Support\Rupiah::format($lap->harga_per_jam) }}/jam</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <button
                    type="button"
                    @click="$dispatch('open-booking', { lapangan_id: qCourt, tanggal: qDate })"
                    class="w-full rounded-xl bg-court-green px-4 py-2.5 text-sm font-semibold text-shuttle-cream hover:bg-court-green/90 transition flex items-center justify-center gap-1.5"
                >
                    <span>Pesan Cepat</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Lapangan Section -->
    <section id="lapangan" class="py-12 sm:py-16 scroll-mt-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rattan-gold/15 px-3 py-1 text-xs font-semibold tracking-wider text-[#7A5423] uppercase">
                        {{ $settings['court_badge'] }}
                    </span>
                    <h2 class="mt-2 font-serif text-2xl sm:text-3xl font-bold text-court-green">{{ $settings['court_title'] }}</h2>
                </div>
                <a href="#jadwal" class="text-xs font-semibold text-court-green hover:text-rattan-gold transition">Lihat Kalender Slot &rarr;</a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @forelse ($lapangan as $lap)
                    <x-glass-card class="flex flex-col justify-between gap-4 hover:shadow-md hover:-translate-y-0.5 transition duration-200 border-t-4 {{ $lap->status === \App\Enums\StatusLapangan::Aktif ? 'border-t-court-green' : 'border-t-status-pending' }}">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold text-rattan-gold">{{ $lap->kode_lapangan }}</span>
                                <x-badge :variant="$lap->status->value">{{ $lap->status->value }}</x-badge>
                            </div>
                            <h3 class="mt-2 font-serif text-lg font-bold text-court-green">{{ $lap->nama_lapangan }}</h3>
                            @if ($lap->keterangan)
                                <p class="mt-1 text-xs text-net-charcoal/70 leading-relaxed">{{ $lap->keterangan }}</p>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-chalk-line flex items-center justify-between">
                            <div>
                                <p class="text-[11px] text-net-charcoal/60">Tarif Reguler</p>
                                <p class="font-mono text-base font-bold text-court-green">
                                    <x-currency :amount="$lap->harga_per_jam" /><span class="text-xs font-normal text-net-charcoal/60">/jam</span>
                                </p>
                            </div>
                            @if ($lap->status === \App\Enums\StatusLapangan::Aktif)
                                <button type="button" x-data @click="$dispatch('open-booking', { lapangan_id: {{ $lap->id }} })" class="rounded-xl bg-court-green px-3.5 py-2 text-xs font-semibold text-shuttle-cream hover:bg-court-green/90 transition">
                                    Pesan
                                </button>
                            @endif
                        </div>
                    </x-glass-card>
                @empty
                    <div class="col-span-full">
                        <x-empty-state title="Belum ada lapangan tersedia" />
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Jadwal Grid Section -->
    @include('landing.partials.scoreboard-grid')

    <!-- Galeri Bento Section + Lightbox -->
    <section id="galeri" class="py-12 sm:py-16 scroll-mt-20" x-data="{ lightbox: null }">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-8">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-court-green/10 px-3 py-1 text-xs font-semibold tracking-wider text-court-green uppercase">
                    {{ $settings['gallery_badge'] }}
                </span>
                <h2 class="mt-2 font-serif text-2xl sm:text-3xl font-bold text-court-green">{{ $settings['gallery_title'] }}</h2>
            </div>

            @if ($galeri->isNotEmpty())
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 auto-rows-[160px] sm:auto-rows-[190px]">
                    @foreach ($galeri as $idx => $foto)
                        <button
                            type="button"
                            @click="lightbox = { url: @js($foto->url_foto), judul: @js($foto->judul ?? 'Galeri Sorga Desa Belega') }"
                            class="group relative overflow-hidden rounded-2xl border border-chalk-line bg-white shadow-sm text-left {{ $idx === 0 && $galeri->count() >= 3 ? 'col-span-2 row-span-2' : '' }}"
                        >
                            <img src="{{ $foto->url_foto }}" alt="{{ $foto->judul ?? 'Galeri Sorga Desa Belega' }}" loading="lazy" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                            @if ($foto->judul)
                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-net-charcoal/80 to-transparent p-3.5">
                                    <p class="text-xs sm:text-sm font-medium text-white truncate">{{ $foto->judul }}</p>
                                </div>
                            @endif
                        </button>
                    @endforeach
                </div>
            @else
                <x-empty-state icon="image" title="Galeri foto belum tersedia" />
            @endif
        </div>

        <!-- Lightbox -->
        <div x-show="lightbox" x-cloak @click="lightbox = null" @keydown.escape.window="lightbox = null" class="fixed inset-0 z-50 flex items-center justify-center bg-net-charcoal/85 backdrop-blur-xs p-4">
            <div class="relative max-w-3xl w-full" @click.stop>
                <img :src="lightbox?.url" :alt="lightbox?.judul" class="w-full max-h-[80vh] object-contain rounded-2xl shadow-2xl">
                <p class="mt-2 text-center text-sm font-medium text-shuttle-cream" x-text="lightbox?.judul"></p>
            </div>
        </div>
    </section>

    <!-- Testimoni Carousel Section -->
    <section id="testimoni" class="py-12 sm:py-16 bg-chalk-line/55 scroll-mt-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6" x-data="{ offset: 0, total: {{ $testimoni->count() }} }">
            <div class="flex items-end justify-between gap-4 mb-8">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rattan-gold/15 px-3 py-1 text-xs font-semibold tracking-wider text-[#7A5423] uppercase">
                        {{ $settings['testimonial_badge'] }}
                    </span>
                    <h2 class="mt-2 font-serif text-2xl sm:text-3xl font-bold text-court-green">{{ $settings['testimonial_title'] }}</h2>
                </div>
                @if ($testimoni->count() > 2)
                    <div class="flex items-center gap-2">
                        <button type="button" @click="offset = (offset - 1 + total) % total" class="rounded-xl border border-chalk-line bg-white p-2 hover:bg-chalk-line transition" aria-label="Testimoni sebelumnya">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" @click="offset = (offset + 1) % total" class="rounded-xl border border-chalk-line bg-white p-2 hover:bg-chalk-line transition" aria-label="Testimoni berikutnya">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
            </div>

            @if ($testimoni->isNotEmpty())
                <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($testimoni as $item)
                        <x-glass-card class="flex flex-col justify-between gap-4 relative">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-0.5 text-status-pending">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <span class="{{ $i <= $item->rating ? 'opacity-100' : 'opacity-25' }}">★</span>
                                        @endfor
                                    </div>
                                    <x-badge variant="gold">{{ $item->platform->value }}</x-badge>
                                </div>
                                <p class="mt-3 text-xs sm:text-sm text-net-charcoal/85 leading-relaxed">
                                    <span class="font-serif text-xl text-rattan-gold/70 leading-none mr-1">&ldquo;</span>{{ $item->komentar }}<span class="font-serif text-xl text-rattan-gold/70 leading-none ml-0.5">&rdquo;</span>
                                </p>
                            </div>
                            <div class="flex items-center gap-2.5 pt-3 border-t border-chalk-line">
                                @if ($item->avatar_url)
                                    <img src="{{ $item->avatar_url }}" alt="{{ $item->nama }}" class="h-8 w-8 rounded-full object-cover">
                                @else
                                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-court-green text-xs font-bold text-smash-lime">
                                        {{ mb_substr($item->nama, 0, 1) }}
                                    </div>
                                @endif
                                <span class="text-xs font-semibold text-court-green truncate">{{ $item->nama }}</span>
                            </div>
                        </x-glass-card>
                    @endforeach
                </div>
            @else
                <x-empty-state icon="message-square" title="Belum ada testimoni" />
            @endif
        </div>
    </section>

    <!-- Kontak & Peta Section -->
    <section id="kontak" class="py-12 sm:py-16 scroll-mt-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-5">
                <x-glass-card class="h-full flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-court-green/10 px-3 py-1 text-xs font-semibold tracking-wider text-court-green uppercase">
                            {{ $settings['contact_badge'] }}
                        </span>
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-court-green">{{ $settings['contact_title'] }}</h2>
                        <p class="text-sm text-net-charcoal/80 leading-relaxed">{{ $settings['contact_desc'] }}</p>

                        <div class="space-y-2.5 pt-2 text-sm">
                            <p class="flex items-start gap-2.5">
                                <i data-lucide="map-pin" class="w-4 h-4 text-rattan-gold shrink-0 mt-0.5"></i>
                                <span>{{ $settings['alamat'] }}</span>
                            </p>
                            <p class="flex items-center gap-2.5">
                                <i data-lucide="clock" class="w-4 h-4 text-rattan-gold shrink-0"></i>
                                <span class="font-mono">{{ $settings['jam_operasional'] }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <a
                            href="https://wa.me/{{ $waAdmin }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full rounded-xl bg-[#25D366] px-5 py-3 text-sm font-semibold text-white hover:opacity-90 transition inline-flex items-center justify-center gap-2 shadow-sm"
                        >
                            <i data-lucide="message-circle" class="w-4 h-4"></i>
                            <span>Chat WhatsApp Admin</span>
                        </a>

                        <div class="flex items-center gap-3 pt-2 border-t border-chalk-line">
                            <span class="text-xs text-net-charcoal/60">Ikuti kami:</span>
                            <a href="{{ $settings['sosmed_instagram'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-chalk-line bg-white p-2 text-net-charcoal hover:text-court-green transition" aria-label="Instagram">
                                <i data-lucide="instagram" class="w-4 h-4"></i>
                            </a>
                            <a href="{{ $settings['sosmed_facebook'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-chalk-line bg-white p-2 text-net-charcoal hover:text-court-green transition" aria-label="Facebook">
                                <i data-lucide="facebook" class="w-4 h-4"></i>
                            </a>
                            <a href="{{ $settings['sosmed_google_maps'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-chalk-line bg-white p-2 text-net-charcoal hover:text-court-green transition" aria-label="Google Maps">
                                <i data-lucide="map" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                </x-glass-card>
            </div>

            <div class="lg:col-span-7">
                <div class="h-full min-h-[320px] overflow-hidden rounded-3xl border border-chalk-line shadow-sm bg-white">
                    <iframe
                        src="{{ $settings['google_maps_iframe'] }}"
                        title="Lokasi {{ $settings['nama_desa'] }}"
                        class="h-full w-full min-h-[320px] border-0"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>
                </div>
            </div>
        </div>
    </section>

    <footer class="border-t border-chalk-line bg-white/60 py-6 text-center text-xs text-net-charcoal/65">
        <p>&copy; {{ now('Asia/Makassar')->year }} {{ $settings['nama_desa'] }}. Seluruh hak cipta dilindungi.</p>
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
                    this.successData = null;
                    this.errorMsg = '';
                    this.form.lapangan_id = detail.lapangan_id || this.courts[0]?.id || '';
                    this.form.tanggal = detail.tanggal || this.todayWita;
                    this.form.jam_mulai = detail.jam_mulai || cfg.jamBuka;
                    this.syncEndTime();
                    this.isOpen = true;
                    this.$nextTick(() => window.initLucideIcons?.());
                },
                close() {
                    this.isOpen = false;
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
