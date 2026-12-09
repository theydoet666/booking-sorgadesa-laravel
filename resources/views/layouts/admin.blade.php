@php
    $user = auth()->user();
    $settingService = app(\App\Services\SettingService::class);
    $brandName = $settingService->get('nama_desa', 'Sorga Desa Belega');
    $logoUrl = $settingService->get('logo_url', '');
    $isSettingsRoute = request()->routeIs('admin.settings.*');
    $activeSettingsTab = (string) request()->query('tab', 'umum');
    $isPosRoute = request()->routeIs('admin.pos.*');
    $activePosTab = (string) request()->query('tab', 'kasir');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $brandName }}</title>
    @if ($logoUrl !== '')
        <link rel="icon" href="{{ $logoUrl }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>[x-cloak] { display: none !important; }</style>
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-shuttle-cream text-net-charcoal antialiased" x-data="{ drawerOpen: false }">
    <div class="flex min-h-screen">
        <!-- Desktop Sidebar -->
        <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-court-green text-shuttle-cream shadow-xl">
            <div class="flex items-center gap-3 px-5 py-5 border-b border-white/10">
                @if ($logoUrl !== '')
                    <img src="{{ $logoUrl }}" alt="Logo" class="h-10 w-10 rounded-xl object-cover bg-white/10">
                @else
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-smash-lime text-court-green font-serif font-bold">
                        SD
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="font-serif text-base font-bold truncate">{{ $brandName }}</p>
                    <p class="text-[11px] text-shuttle-cream/70 truncate">Panel Pengelola</p>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.dashboard') ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    <span>Ringkasan</span>
                </a>
                <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.bookings.*') ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                    <i data-lucide="calendar-check" class="w-4 h-4"></i>
                    <span>Kelola Booking</span>
                </a>
                <a href="{{ route('admin.schedules.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.schedules.*') ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                    <i data-lucide="repeat" class="w-4 h-4"></i>
                    <span>Jadwal Member</span>
                </a>
                <div x-data="{ open: @json($isPosRoute) }" class="space-y-1">
                    <div class="flex items-center justify-between rounded-xl transition {{ $isPosRoute ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                        <a href="{{ route('admin.pos.index') }}" class="flex flex-1 items-center gap-3 px-3.5 py-2.5">
                            <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                            <span>POS &amp; Inventaris</span>
                        </a>
                        <button
                            type="button"
                            @click="open = !open"
                            class="px-2.5 py-2.5 text-shuttle-cream/70 hover:text-white transition"
                            aria-label="Toggle sub-menu POS"
                        >
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                        </button>
                    </div>

                    <div x-show="open" x-cloak class="ml-4 pl-3 border-l border-white/15 space-y-0.5 text-xs">
                        @include('layouts.partials.pos-submenu', ['activeTab' => $activePosTab, 'isPosRoute' => $isPosRoute])
                    </div>
                </div>
                @can('view-reports')
                    <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.reports.*') ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                        <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                        <span>Laporan Keuangan</span>
                    </a>
                @endcan
                @can('manage-settings')
                    <div x-data="{ open: @json($isSettingsRoute) }" class="space-y-1">
                        <div class="flex items-center justify-between rounded-xl transition {{ $isSettingsRoute ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                            <a href="{{ route('admin.settings.index') }}" class="flex flex-1 items-center gap-3 px-3.5 py-2.5">
                                <i data-lucide="settings" class="w-4 h-4"></i>
                                <span>Pengaturan Sistem</span>
                            </a>
                            <button
                                type="button"
                                @click="open = !open"
                                class="px-2.5 py-2.5 text-shuttle-cream/70 hover:text-white transition"
                                aria-label="Toggle sub-menu pengaturan"
                            >
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                            </button>
                        </div>

                        <div x-show="open" x-cloak class="ml-4 pl-3 border-l border-white/15 space-y-0.5 text-xs">
                            @include('layouts.partials.settings-submenu', ['activeTab' => $activeSettingsTab, 'isSettingsRoute' => $isSettingsRoute])
                        </div>
                    </div>
                @endcan
            </nav>

            <div class="border-t border-white/10 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate">{{ $user?->nama }}</p>
                        <span class="inline-block mt-0.5 rounded-full bg-smash-lime/20 px-2 py-0.5 text-[11px] font-semibold text-smash-lime">
                            {{ $user?->role->value }}
                        </span>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <button type="button" @click="$dispatch('open-modal', 'change-password')" class="rounded-lg bg-white/10 px-2.5 py-2 text-center hover:bg-white/20 transition flex items-center justify-center gap-1">
                        <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                        <span>Sandi</span>
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-status-danger/80 px-2.5 py-2 text-center hover:bg-status-danger transition flex items-center justify-center gap-1">
                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Mobile Drawer -->
        <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-50 lg:hidden">
            <div @click="drawerOpen = false" class="fixed inset-0 bg-net-charcoal/50 backdrop-blur-xs"></div>
            <aside class="relative flex h-full w-72 max-w-[85vw] flex-col bg-court-green text-shuttle-cream shadow-2xl">
                <div class="flex items-center justify-between px-5 py-4 border-b border-white/10">
                    <div>
                        <p class="font-serif text-base font-bold">{{ $brandName }}</p>
                        <p class="text-xs text-shuttle-cream/70">{{ $user?->nama }} ({{ $user?->role->value }})</p>
                    </div>
                    <button type="button" @click="drawerOpen = false" class="rounded-lg p-1.5 text-shuttle-cream/80 hover:bg-white/10" aria-label="Tutup menu">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.dashboard') ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                        <span>Ringkasan</span>
                    </a>
                    <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.bookings.*') ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                        <i data-lucide="calendar-check" class="w-4 h-4"></i>
                        <span>Kelola Booking</span>
                    </a>
                    <a href="{{ route('admin.schedules.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.schedules.*') ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                        <i data-lucide="repeat" class="w-4 h-4"></i>
                        <span>Jadwal Member</span>
                    </a>
                    <div x-data="{ open: @json($isPosRoute) }" class="space-y-1">
                        <div class="flex items-center justify-between rounded-xl {{ $isPosRoute ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                            <a href="{{ route('admin.pos.index') }}" class="flex flex-1 items-center gap-3 px-3.5 py-2.5">
                                <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                                <span>POS &amp; Inventaris</span>
                            </a>
                            <button
                                type="button"
                                @click="open = !open"
                                class="px-2.5 py-2.5 text-shuttle-cream/70 hover:text-white transition"
                                aria-label="Toggle sub-menu POS"
                            >
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                            </button>
                        </div>

                        <div x-show="open" x-cloak class="ml-4 pl-3 border-l border-white/15 space-y-0.5 text-xs">
                            @include('layouts.partials.pos-submenu', ['activeTab' => $activePosTab, 'isPosRoute' => $isPosRoute])
                        </div>
                    </div>
                    @can('view-reports')
                        <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.reports.*') ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                            <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                            <span>Laporan Keuangan</span>
                        </a>
                    @endcan
                    @can('manage-settings')
                        <div x-data="{ open: @json($isSettingsRoute) }" class="space-y-1">
                            <div class="flex items-center justify-between rounded-xl {{ $isSettingsRoute ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/85 hover:bg-white/10' }}">
                                <a href="{{ route('admin.settings.index') }}" class="flex flex-1 items-center gap-3 px-3.5 py-2.5">
                                    <i data-lucide="settings" class="w-4 h-4"></i>
                                    <span>Pengaturan Sistem</span>
                                </a>
                                <button
                                    type="button"
                                    @click="open = !open"
                                    class="px-2.5 py-2.5 text-shuttle-cream/70 hover:text-white transition"
                                    aria-label="Toggle sub-menu pengaturan"
                                >
                                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                                </button>
                            </div>

                            <div x-show="open" x-cloak class="ml-4 pl-3 border-l border-white/15 space-y-0.5 text-xs">
                                @include('layouts.partials.settings-submenu', ['activeTab' => $activeSettingsTab, 'isSettingsRoute' => $isSettingsRoute])
                            </div>
                        </div>
                    @endcan
                </nav>
                <div class="border-t border-white/10 p-4 grid grid-cols-2 gap-2 text-xs">
                    <button type="button" @click="drawerOpen = false; $dispatch('open-modal', 'change-password')" class="rounded-lg bg-white/10 px-2.5 py-2 text-center hover:bg-white/20">Ganti Sandi</button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-status-danger/80 px-2.5 py-2 text-center hover:bg-status-danger">Keluar</button>
                    </form>
                </div>
            </aside>
        </div>

        <!-- Main Content -->
        <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-chalk-line bg-shuttle-cream/90 backdrop-blur-md px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" @click="drawerOpen = true" class="lg:hidden rounded-xl border border-chalk-line bg-white p-2 text-court-green" aria-label="Buka menu">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>
                    <h1 class="font-serif text-lg sm:text-xl font-bold text-court-green truncate">@yield('title', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-2">
                    <x-badge variant="gold">{{ $user?->role->value }}</x-badge>
                    <button type="button" @click="$dispatch('open-modal', 'change-password')" class="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-chalk-line bg-white px-3 py-1.5 text-xs font-medium hover:bg-chalk-line transition">
                        <i data-lucide="key-round" class="w-3.5 h-3.5 text-court-green"></i>
                        <span>Ganti Sandi</span>
                    </button>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 space-y-5">
                @if ($user?->must_change_password)
                    <div class="rounded-2xl border border-status-pending/50 bg-status-pending/15 px-4 py-3 text-sm text-[#7A4908] flex flex-wrap items-center justify-between gap-3" role="alert">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 text-status-pending"></i>
                            <span>Anda masih menggunakan kata sandi sementara. Demi keamanan, segera ubah kata sandi Anda.</span>
                        </div>
                        <button type="button" @click="$dispatch('open-modal', 'change-password')" class="rounded-xl bg-[#9A5B0B] px-3.5 py-1.5 text-xs font-semibold text-white hover:opacity-90 transition">
                            Ubah Sekarang
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-xl border border-status-danger/30 bg-status-danger/10 px-4 py-3 text-sm text-status-danger">
                        {{ $errors->first() }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Modal Ganti Kata Sandi -->
    <x-modal name="change-password" title="Ganti Kata Sandi">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <div x-data="{ show: false }">
                <label for="modal_password_lama" class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Kata Sandi Lama</label>
                <div class="relative">
                    <input id="modal_password_lama" name="password_lama" :type="show ? 'text' : 'password'" required class="w-full rounded-xl border border-chalk-line bg-white px-3.5 py-2.5 pr-10 text-sm focus:border-court-green focus:outline-none">
                    <button type="button" @click="show = !show" class="absolute inset-y-0 right-2.5 flex items-center text-net-charcoal/60">
                        <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
                        <i x-show="show" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div x-data="{ show: false }">
                <label for="modal_password" class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Kata Sandi Baru</label>
                <div class="relative">
                    <input id="modal_password" name="password" :type="show ? 'text' : 'password'" required class="w-full rounded-xl border border-chalk-line bg-white px-3.5 py-2.5 pr-10 text-sm focus:border-court-green focus:outline-none">
                    <button type="button" @click="show = !show" class="absolute inset-y-0 right-2.5 flex items-center text-net-charcoal/60">
                        <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
                        <i x-show="show" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                    </button>
                </div>
                <p class="mt-1 text-xs text-net-charcoal/60">Minimal 8 karakter, minimal 1 huruf besar dan 1 angka.</p>
            </div>

            <div x-data="{ show: false }">
                <label for="modal_password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Konfirmasi Kata Sandi Baru</label>
                <div class="relative">
                    <input id="modal_password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" required class="w-full rounded-xl border border-chalk-line bg-white px-3.5 py-2.5 pr-10 text-sm focus:border-court-green focus:outline-none">
                    <button type="button" @click="show = !show" class="absolute inset-y-0 right-2.5 flex items-center text-net-charcoal/60">
                        <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
                        <i x-show="show" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="$dispatch('close-modal', 'change-password')" class="rounded-xl border border-chalk-line px-4 py-2 text-sm font-medium hover:bg-chalk-line">Batal</button>
                <button type="submit" class="rounded-xl bg-court-green px-4 py-2 text-sm font-semibold text-shuttle-cream hover:bg-court-green/90">Simpan</button>
            </div>
        </form>
    </x-modal>

    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                window.SorgaAlert?.success('Berhasil', @json(session('success')));
            });
        </script>
    @endif
</body>
</html>
