@props([
    'name' => 'modal',
    'title' => '',
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="open = false"
        class="fixed inset-0 bg-net-charcoal/50 backdrop-blur-xs"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95"
        class="relative w-full {{ $maxWidth }} max-h-[90vh] overflow-y-auto rounded-t-3xl sm:rounded-2xl bg-shuttle-cream border border-chalk-line shadow-2xl p-5 sm:p-6 z-10"
    >
        <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-status-inactive/60 sm:hidden"></div>

        @if ($title !== '')
            <div class="flex items-center justify-between gap-3 pb-3 mb-4 border-b border-chalk-line">
                <h3 class="font-serif text-lg font-semibold text-court-green">{{ $title }}</h3>
                <button
                    type="button"
                    @click="open = false"
                    class="rounded-lg p-1.5 text-net-charcoal/70 hover:bg-chalk-line hover:text-net-charcoal transition"
                    aria-label="Tutup"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        @endif

        <div>
            {{ $slot }}
        </div>
    </div>
</div>
