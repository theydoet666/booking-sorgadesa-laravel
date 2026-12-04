@extends('layouts.admin')

@section('title', 'Pengaturan Sistem')

@section('content')
    <div class="space-y-5">
        <!-- Sub-Tab Navigation -->
        <div class="flex flex-wrap items-center gap-2 border-b border-chalk-line pb-3">
            @php
                $tabs = [
                    'umum' => 'Umum',
                    'lapangan' => 'Lapangan',
                    'galeri' => 'Galeri',
                    'testimoni' => 'Testimoni',
                    'konten' => 'Konten Landing',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route('admin.settings.index', ['tab' => $key]) }}"
                    class="rounded-xl px-3.5 py-2 text-xs sm:text-sm font-semibold transition {{ $tab === $key ? 'bg-court-green text-shuttle-cream' : 'bg-white border border-chalk-line text-net-charcoal hover:bg-chalk-line' }}"
                >
                    {{ $label }}
                </a>
            @endforeach

            @can('manage-staff')
                <a
                    href="{{ route('admin.settings.index', ['tab' => 'staf']) }}"
                    class="rounded-xl px-3.5 py-2 text-xs sm:text-sm font-semibold transition {{ $tab === 'staf' ? 'bg-court-green text-shuttle-cream' : 'bg-white border border-chalk-line text-net-charcoal hover:bg-chalk-line' }}"
                >
                    Staf
                </a>
            @endcan

            @can('view-logs')
                <a
                    href="{{ route('admin.settings.index', ['tab' => 'log']) }}"
                    class="rounded-xl px-3.5 py-2 text-xs sm:text-sm font-semibold transition {{ $tab === 'log' ? 'bg-court-green text-shuttle-cream' : 'bg-white border border-chalk-line text-net-charcoal hover:bg-chalk-line' }}"
                >
                    Log Aktivitas
                </a>
            @endcan
        </div>

        @if (session('temp_password_info'))
            <div class="rounded-2xl border border-status-pending/50 bg-status-pending/15 px-4 py-3 text-sm text-[#7A4908] font-mono">
                {{ session('temp_password_info') }}
            </div>
        @endif

        @include('admin.settings.tabs.' . $tab)
    </div>
@endsection
