@props([
    'variant' => 'inactive',
])

@php
    $classes = match ($variant) {
        'success', 'Aktif', 'Dikonfirmasi', 'Lunas' => 'bg-smash-lime/35 text-court-green border-smash-lime/60',
        'pending', 'Pending', 'DP' => 'bg-status-pending/20 text-[#9A5B0B] border-status-pending/40',
        'danger', 'Dibatalkan', 'Nonaktif', 'Non-Aktif', 'Belum Bayar' => 'bg-status-danger/15 text-status-danger border-status-danger/30',
        'gold', 'Maintenance', 'Selesai' => 'bg-rattan-gold/20 text-[#7A5423] border-rattan-gold/40',
        default => 'bg-status-inactive/25 text-net-charcoal border-status-inactive/50',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold tracking-wide {$classes}"]) }}>
    {{ $slot }}
</span>
