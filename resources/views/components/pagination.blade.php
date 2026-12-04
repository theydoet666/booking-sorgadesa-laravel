@props([
    'paginator',
    'perPageOptions' => [5, 10],
    'showPerPage' => true,
])

@if ($paginator->hasPages() || $showPerPage)
    <div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-chalk-line text-sm']) }}>
        @if ($showPerPage)
            <form method="GET" class="flex items-center gap-2 text-net-charcoal/80">
                @foreach (request()->except(['per_page', 'page']) as $key => $value)
                    @if (is_scalar($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="per_page_{{ $attributes->get('id', 'default') }}" class="text-xs font-medium">Tampilkan</label>
                <select
                    id="per_page_{{ $attributes->get('id', 'default') }}"
                    name="per_page"
                    onchange="this.form.submit()"
                    class="rounded-lg border border-chalk-line bg-white px-2.5 py-1 text-xs font-mono text-net-charcoal focus:border-court-green focus:outline-none"
                >
                    @foreach ($perPageOptions as $size)
                        <option value="{{ $size }}" @selected((int) request('per_page', $paginator->perPage()) === $size)>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
                <span class="text-xs">per halaman</span>
            </form>
        @endif

        @if ($paginator->hasPages())
            <div class="overflow-x-auto">
                {{ $paginator->withQueryString()->links() }}
            </div>
        @endif
    </div>
@endif
