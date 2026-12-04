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

    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script type="application/ld+json">@json($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
</head>
<body class="min-h-screen bg-shuttle-cream text-net-charcoal antialiased pb-24 md:pb-0">
    <!-- Minimal Architectural Navbar -->
    <header class="sticky top-0 z-40 border-b border-chalk-line bg-shuttle-cream/95 backdrop-blur-md">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="#beranda" class="flex items-center gap-2.5 min-w-0">
                @if (!empty($settings['logo_url']))
                    <img src="{{ $settings['logo_url'] }}" alt="Logo {{ $settings['nama_desa'] }}" class="h-9 w-9 rounded-xl object-cover border border-chalk-line">
                @else
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-court-green text-smash-lime font-serif font-bold text-sm">SD</div>
                @endif
                <span class="font-serif text-lg font-bold text-court-green truncate">{{ $settings['nama_desa'] }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-xs font-semibold uppercase tracking-widest text-net-charcoal/70">
                <a href="#lapangan" class="hover:text-court-green transition">Lapangan</a>
                <a href="#jadwal" class="hover:text-court-green transition">Jadwal</a>
                <a href="#galeri" class="hover:text-court-green transition">Galeri</a>
                <a href="#testimoni" class="hover:text-court-green transition">Testimoni</a>
                <a href="#kontak" class="hover:text-court-green transition">Kontak</a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-chalk-line bg-white px-3 py-2 text-xs font-semibold text-net-charcoal hover:border-court-green transition">
                    <i data-lucide="user" class="w-3.5 h-3.5"></i>
                    <span>Staf</span>
                </a>
                <button type="button" x-data @click="$dispatch('open-booking', {})" class="rounded-xl bg-court-green px-4 py-2 text-xs sm:text-sm font-semibold text-shuttle-cream hover:bg-court-green/90 transition">
                    Pesan Sekarang
                </button>
            </div>
        </div>
    </header>

    <!-- Centered Editorial Hero + 3 Bento Stats -->
    <section id="beranda" class="relative overflow-hidden bg-court-green text-shuttle-cream">
        @if (!empty($settings['hero_bg_image']))
            <img src="{{ $settings['hero_bg_image'] }}" alt="{{ $settings['nama_desa'] }}" class="absolute inset-0 h-full w-full object-cover opacity-20">
        @endif

        <div class="relative mx-auto max-w-4xl px-4 sm:px-6 pt-14 pb-16 sm:pt-20 sm:pb-20 text-center space-y-6">
            <span class="inline-block font-mono text-[11px] font-semibold uppercase tracking-[0.25em] text-smash-lime">
                {{ $settings['hero_badge'] }}
            </span>

            <h1 class="font-serif text-3xl sm:text-5xl lg:text-[3.5rem] font-bold leading-[1.1] text-shuttle-cream">
                {{ $settings['hero_title'] }}
            </h1>

            <p class="mx-auto max-w-2xl text-sm sm:text-base text-shuttle-cream/85 leading-relaxed">
                {{ $settings['hero_desc'] }}
            </p>

            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <button type="button" x-data @click="$dispatch('open-booking', {})" class="rounded-xl bg-smash-lime px-6 py-3 text-sm font-bold text-net-charcoal hover:brightness-95 transition inline-flex items-center gap-2">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                    <span>Pesan Lapangan</span>
                </button>
                <a href="#jadwal" class="rounded-xl border border-white/25 px-5 py-3 text-sm font-semibold text-shuttle-cream hover:bg-white/10 transition">
                    Lihat Jadwal Kosong
                </a>
            </div>

            <!-- 3 Bento Stats -->
            @php
                $minPrice = $lapanganAktif->min('harga_per_jam') ?? 50000;
            @endphp
            <div class="pt-6 grid grid-cols-1 sm:grid-cols-3 gap-3 text-left">
                <div class="rounded-2xl border border-white/15 bg-white/10 backdrop-blur-sm p-4">
                    <p class="font-mono text-[10px] uppercase tracking-widest text-smash-lime">Fasilitas</p>
                    <p class="mt-1 font-serif text-xl font-bold text-white">{{ $lapanganAktif->count() }} Lapangan Aktif</p>
                    <p class="text-xs text-shuttle-cream/70">{{ $settings['hero_sub_title'] }}</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 backdrop-blur-sm p-4">
                    <p class="font-mono text-[10px] uppercase tracking-widest text-smash-lime">Operasional</p>
                    <p class="mt-1 font-mono text-xl font-bold text-white">{{ $settings['jam_operasional'] }}</p>
                    <p class="text-xs text-shuttle-cream/70">Buka Setiap Hari</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 backdrop-blur-sm p-4">
                    <p class="font-mono text-[10px] uppercase tracking-widest text-smash-lime">Tarif Mulai</p>
                    <p class="mt-1 font-mono text-xl font-bold text-white">Rp {{ \App\Support\Rupiah::format($minPrice) }}<span class="text-xs font-normal">/jam</span></p>
                    <p class="text-xs text-shuttle-cream/70">Konfirmasi Instan via WA</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Lapangan Section -->
    <section id="lapangan" class="py-12 sm:py-16 scroll-mt-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-8">
                <span class="font-mono text-[11px] font-semibold uppercase tracking-[0.2em] text-rattan-gold">
                    {{ $settings['court_badge'] }}
                </span>
                <h2 class="mt-2 font-serif text-2xl sm:text-4xl font-bold text-court-green">{{ $settings['court_title'] }}</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @forelse ($lapangan as $lap)
                    <div class="rounded-2xl border border-chalk-line bg-white/80 p-5 flex flex-col justify-between gap-5 hover:border-court-green transition">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold text-rattan-gold">{{ $lap->kode_lapangan }}</span>
                                <x-badge :variant="$lap->status->value">{{ $lap->status->value }}</x-badge>
                            </div>
                            <h3 class="mt-3 font-serif text-xl font-bold text-court-green">{{ $lap->nama_lapangan }}</h3>
                            @if ($lap->keterangan)
                                <p class="mt-1.5 text-xs text-net-charcoal/70 leading-relaxed">{{ $lap->keterangan }}</p>
                            @endif
                        </div>

                        <div class="pt-4 border-t border-chalk-line flex items-center justify-between">
                            <div>
                                <p class="text-[11px] text-net-charcoal/60">Tarif Reguler</p>
                                <p class="font-mono text-base font-bold text-court-green">
                                    <x-currency :amount="$lap->harga_per_jam" /><span class="text-xs font-normal text-net-charcoal/60">/jam</span>
                                </p>
                            </div>
                            @if ($lap->status === \App\Enums\StatusLapangan::Aktif)
                                <button type="button" x-data @click="$dispatch('open-booking', { lapangan_id: {{ $lap->id }} })" class="rounded-xl border border-court-green px-3.5 py-2 text-xs font-semibold text-court-green hover:bg-court-green hover:text-shuttle-cream transition">
                                    Pesan
                                </button>
                            @endif
                        </div>
                    </div>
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

    <!-- Galeri Section -->
    <section id="galeri" class="py-12 sm:py-16 border-t border-chalk-line scroll-mt-20" x-data="{ lightbox: null }">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-8">
                <span class="font-mono text-[11px] font-semibold uppercase tracking-[0.2em] text-rattan-gold">
                    {{ $settings['gallery_badge'] }}
                </span>
                <h2 class="mt-2 font-serif text-2xl sm:text-4xl font-bold text-court-green">{{ $settings['gallery_title'] }}</h2>
            </div>

            @if ($galeri->isNotEmpty())
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @foreach ($galeri as $foto)
                        <button
                            type="button"
                            @click="lightbox = { url: @js($foto->url_foto), judul: @js($foto->judul ?? 'Galeri Sorga Desa Belega') }"
                            class="group relative overflow-hidden rounded-2xl border border-chalk-line bg-white aspect-[4/3] text-left"
                        >
                            <img src="{{ $foto->url_foto }}" alt="{{ $foto->judul ?? 'Galeri Sorga Desa Belega' }}" loading="lazy" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                            @if ($foto->judul)
                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-net-charcoal/80 to-transparent p-3">
                                    <p class="text-xs font-medium text-white truncate">{{ $foto->judul }}</p>
                                </div>
                            @endif
                        </button>
                    @endforeach
                </div>
            @else
                <x-empty-state icon="image" title="Galeri foto belum tersedia" />
            @endif
        </div>

        <div x-show="lightbox" x-cloak @click="lightbox = null" @keydown.escape.window="lightbox = null" class="fixed inset-0 z-50 flex items-center justify-center bg-net-charcoal/85 backdrop-blur-xs p-4">
            <div class="relative max-w-3xl w-full" @click.stop>
                <img :src="lightbox?.url" :alt="lightbox?.judul" class="w-full max-h-[80vh] object-contain rounded-2xl shadow-2xl">
                <p class="mt-2 text-center text-sm font-medium text-shuttle-cream" x-text="lightbox?.judul"></p>
            </div>
        </div>
    </section>

    <!-- Testimoni Editorial Carousel + Pagination Dots -->
    <section id="testimoni" class="py-12 sm:py-16 border-t border-chalk-line bg-white/50 scroll-mt-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6" x-data="{ offset: 0, total: {{ $testimoni->count() }} }">
            <div class="flex items-end justify-between gap-4 mb-8">
                <div>
                    <span class="font-mono text-[11px] font-semibold uppercase tracking-[0.2em] text-rattan-gold">
                        {{ $settings['testimonial_badge'] }}
                    </span>
                    <h2 class="mt-2 font-serif text-2xl sm:text-4xl font-bold text-court-green">{{ $settings['testimonial_title'] }}</h2>
                </div>
                @if ($testimoni->count() > 2)
                    <div class="flex items-center gap-2">
                        <button type="button" @click="offset = (offset - 1 + total) % total" class="rounded-xl border border-chalk-line bg-white p-2 hover:border-court-green transition" aria-label="Testimoni sebelumnya">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" @click="offset = (offset + 1) % total" class="rounded-xl border border-chalk-line bg-white p-2 hover:border-court-green transition" aria-label="Testimoni berikutnya">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
            </div>

            @if ($testimoni->isNotEmpty())
                <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($testimoni as $item)
                        <div class="rounded-2xl border border-chalk-line bg-shuttle-cream/70 p-5 flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-serif text-3xl leading-none text-rattan-gold">&ldquo;</span>
                                    <x-badge variant="gold">{{ $item->platform->value }}</x-badge>
                                </div>
                                <p class="mt-2 text-xs sm:text-sm text-net-charcoal/85 leading-relaxed">{{ $item->komentar }}</p>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-3 border-t border-chalk-line">
                                <div class="flex items-center gap-2 min-w-0">
                                    @if ($item->avatar_url)
                                        <img src="{{ $item->avatar_url }}" alt="{{ $item->nama }}" class="h-7 w-7 rounded-full object-cover">
                                    @else
                                        <div class="flex h-7 w-7 items-center justify-center rounded-full bg-court-green text-xs font-bold text-smash-lime shrink-0">
                                            {{ mb_substr($item->nama, 0, 1) }}
                                        </div>
                                    @endif
                                    <span class="text-xs font-semibold text-court-green truncate">{{ $item->nama }}</span>
                                </div>
                                <div class="text-status-pending text-xs shrink-0">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <span class="{{ $i <= $item->rating ? 'opacity-100' : 'opacity-25' }}">★</span>
                                    @endfor
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($testimoni->count() > 1)
                    <div class="mt-6 flex justify-center gap-1.5">
                        @foreach ($testimoni as $idx => $t)
                            <button
                                type="button"
                                @click="offset = {{ $idx }}"
                                :class="offset === {{ $idx }} ? 'w-6 bg-court-green' : 'w-2 bg-status-inactive'"
                                class="h-2 rounded-full transition-all"
                                aria-label="Slide {{ $idx + 1 }}"
                            ></button>
                        @endforeach
                    </div>
                @endif
            @else
                <x-empty-state icon="message-square" title="Belum ada testimoni" />
            @endif
        </div>
    </section>

    <!-- Kontak & Peta Section -->
    <section id="kontak" class="py-12 sm:py-16 border-t border-chalk-line scroll-mt-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-5">
                <div class="h-full rounded-3xl border border-chalk-line bg-white/85 p-6 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <span class="font-mono text-[11px] font-semibold uppercase tracking-[0.2em] text-rattan-gold">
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
                            class="w-full rounded-xl bg-[#25D366] px-5 py-3 text-sm font-semibold text-white hover:opacity-90 transition inline-flex items-center justify-center gap-2"
                        >
                            <i data-lucide="message-circle" class="w-4 h-4"></i>
                            <span>Chat WhatsApp Admin</span>
                        </a>

                        <div class="flex items-center gap-3 pt-2 border-t border-chalk-line">
                            <span class="text-xs text-net-charcoal/60">Ikuti kami:</span>
                            <a href="{{ $settings['sosmed_instagram'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-chalk-line bg-shuttle-cream p-2 text-net-charcoal hover:border-court-green transition" aria-label="Instagram">
                                <i data-lucide="instagram" class="w-4 h-4"></i>
                            </a>
                            <a href="{{ $settings['sosmed_facebook'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-chalk-line bg-shuttle-cream p-2 text-net-charcoal hover:border-court-green transition" aria-label="Facebook">
                                <i data-lucide="facebook" class="w-4 h-4"></i>
                            </a>
                            <a href="{{ $settings['sosmed_google_maps'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-chalk-line bg-shuttle-cream p-2 text-net-charcoal hover:border-court-green transition" aria-label="Google Maps">
                                <i data-lucide="map" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7">
                <div class="h-full min-h-[320px] overflow-hidden rounded-3xl border border-chalk-line bg-white">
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
