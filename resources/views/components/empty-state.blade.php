@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => '',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-10 px-4 rounded-2xl border border-dashed border-chalk-line bg-white/40']) }}>
    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-chalk-line text-court-green">
        <i data-lucide="{{ $icon }}" class="w-6 h-6"></i>
    </div>
    <p class="font-serif text-base font-semibold text-net-charcoal">{{ $title }}</p>
    @if ($description !== '')
        <p class="mt-1 max-w-sm text-sm text-net-charcoal/70">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
