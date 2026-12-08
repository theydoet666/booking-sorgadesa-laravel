@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => '',
])

<div {{ $attributes->merge(['class' => 'nb-empty']) }}>
    <div class="nb-empty__icon">
        <i data-lucide="{{ $icon }}" class="h-5 w-5"></i>
    </div>
    <p class="nb-display text-base uppercase">{{ $title }}</p>
    @if ($description !== '')
        <p class="mx-auto mt-1 max-w-sm text-sm font-medium">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
