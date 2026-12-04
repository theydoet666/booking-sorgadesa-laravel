@props([
    'padding' => 'p-5 sm:p-6',
])

<div {{ $attributes->merge(['class' => "bg-white/75 backdrop-blur-md border border-chalk-line shadow-sm rounded-2xl {$padding}"]) }}>
    {{ $slot }}
</div>
