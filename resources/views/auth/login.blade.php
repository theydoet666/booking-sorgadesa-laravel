<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Staf — {{ $settings['nama_desa'] ?? 'Sorga Desa Belega' }}</title>
    @if (!empty($settings['logo_url']))
        <link rel="icon" href="{{ $settings['logo_url'] }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-shuttle-cream text-net-charcoal antialiased flex flex-col justify-center px-4 py-10 relative overflow-hidden">
    <div class="pointer-events-none absolute inset-0 opacity-30" style="background: radial-gradient(circle at 15% 20%, #C9DB4A 0%, transparent 45%), radial-gradient(circle at 85% 80%, #B98B4E 0%, transparent 45%);"></div>

    <div class="relative z-10 mx-auto w-full max-w-md">
        <x-glass-card padding="p-6 sm:p-8">
            <div class="text-center">
                @if (!empty($settings['logo_url']))
                    <img src="{{ $settings['logo_url'] }}" alt="Logo {{ $settings['nama_desa'] ?? 'Sorga Desa Belega' }}" class="mx-auto h-14 w-14 rounded-2xl object-cover border border-chalk-line shadow-sm">
                @else
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-court-green text-smash-lime shadow-sm">
                        <i data-lucide="shield-check" class="w-7 h-7"></i>
                    </div>
                @endif

                <h1 class="mt-4 font-serif text-2xl font-bold text-court-green">Portal Staf &amp; Admin</h1>
                <p class="mt-1 text-sm text-net-charcoal/70">{{ $settings['nama_desa'] ?? 'Sorga Desa Belega' }}</p>
            </div>

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-status-danger/30 bg-status-danger/10 px-4 py-3 text-sm text-status-danger flex items-start gap-2.5" role="alert">
                    <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="username" class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1.5">Username</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-net-charcoal/50">
                            <i data-lucide="user" class="w-4 h-4"></i>
                        </span>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="contoh: kasir.demo"
                            class="w-full rounded-xl border border-chalk-line bg-white/90 pl-10 pr-4 py-2.5 text-sm text-net-charcoal focus:border-court-green focus:outline-none focus:ring-2 focus:ring-court-green/20"
                        >
                    </div>
                </div>

                <div x-data="{ show: false }">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-net-charcoal/50">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                        </span>
                        <input
                            id="password"
                            name="password"
                            :type="show ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full rounded-xl border border-chalk-line bg-white/90 pl-10 pr-11 py-2.5 text-sm text-net-charcoal focus:border-court-green focus:outline-none focus:ring-2 focus:ring-court-green/20"
                        >
                        <button
                            type="button"
                            @click="show = !show"
                            class="absolute inset-y-0 right-2.5 flex items-center rounded-lg px-1.5 text-net-charcoal/60 hover:text-court-green transition"
                            :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        >
                            <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
                            <i x-show="show" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-net-charcoal/80 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-chalk-line text-court-green focus:ring-court-green">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-xl bg-court-green px-4 py-3 text-sm font-semibold text-shuttle-cream shadow-sm hover:bg-court-green/90 active:scale-[0.99] transition flex items-center justify-center gap-2"
                >
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                    <span>Masuk ke Dashboard</span>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-chalk-line text-center">
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-rattan-gold hover:text-court-green transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Landing Page</span>
                </a>
            </div>
        </x-glass-card>
    </div>
</body>
</html>
