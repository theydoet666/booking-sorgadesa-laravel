<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sorga Desa Belega — Booking Lapangan Badminton & POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-shuttle-cream text-net-charcoal antialiased">
    <main class="mx-auto max-w-4xl px-4 py-12 space-y-6">
        <x-glass-card>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <x-badge variant="success">Fondasi Fase 0</x-badge>
                    <h1 class="mt-2 font-serif text-3xl font-bold text-court-green">Sorga Desa Belega</h1>
                    <p class="mt-1 text-sm text-net-charcoal/80">Sistem Booking Lapangan Badminton &amp; Point of Sale</p>
                </div>
                <div class="text-right">
                    <span class="text-xs uppercase tracking-wider text-rattan-gold font-semibold">Tarif Mulai</span>
                    <div class="text-xl font-bold text-court-green">
                        <x-currency :amount="50000" />
                    </div>
                </div>
            </div>
        </x-glass-card>
    </main>
</body>
</html>
