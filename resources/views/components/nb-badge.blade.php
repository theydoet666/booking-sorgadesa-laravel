@props([
    'variant' => 'inactive',
])

@php
    $classes = match ($variant) {
        'success', 'Aktif', 'Dikonfirmasi', 'Lunas' => 'nb-badge--success',
        'pending', 'Pending', 'DP' => 'nb-badge--pending',
        'danger', 'Dibatalkan', 'Nonaktif', 'Non-Aktif', 'Belum Bayar' => 'nb-badge--danger',
        'gold', 'Maintenance', 'Selesai' => 'nb-badge--gold',
        default => 'nb-badge--muted',
    };
@endphp

<span {{ $attributes->merge(['class' => "nb-badge {$classes}"]) }}>
    {{ $slot }}
</span>
