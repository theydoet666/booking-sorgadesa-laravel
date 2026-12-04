@props([
    'amount' => 0,
])

<span {{ $attributes->merge(['class' => 'font-mono tabular-nums']) }}>
    Rp {{ \App\Support\Rupiah::format($amount) }}
</span>
