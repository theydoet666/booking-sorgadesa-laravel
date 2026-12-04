@php
    $settingsTabs = [
        'umum' => 'Umum',
        'lapangan' => 'Lapangan',
        'galeri' => 'Galeri',
        'testimoni' => 'Testimoni',
        'konten' => 'Konten Landing',
    ];
@endphp

@foreach ($settingsTabs as $key => $label)
    <a
        href="{{ route('admin.settings.index', ['tab' => $key]) }}"
        class="flex items-center gap-2 rounded-lg px-3 py-2 transition {{ $isSettingsRoute && $activeTab === $key ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/75 hover:bg-white/10 hover:text-shuttle-cream' }}"
    >
        <span class="h-1.5 w-1.5 rounded-full {{ $isSettingsRoute && $activeTab === $key ? 'bg-smash-lime' : 'bg-shuttle-cream/40' }}"></span>
        <span>{{ $label }}</span>
    </a>
@endforeach

@can('manage-staff')
    <a
        href="{{ route('admin.settings.index', ['tab' => 'staf']) }}"
        class="flex items-center gap-2 rounded-lg px-3 py-2 transition {{ $isSettingsRoute && $activeTab === 'staf' ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/75 hover:bg-white/10 hover:text-shuttle-cream' }}"
    >
        <span class="h-1.5 w-1.5 rounded-full {{ $isSettingsRoute && $activeTab === 'staf' ? 'bg-smash-lime' : 'bg-shuttle-cream/40' }}"></span>
        <span>Staf</span>
    </a>
@endcan

@can('view-logs')
    <a
        href="{{ route('admin.settings.index', ['tab' => 'log']) }}"
        class="flex items-center gap-2 rounded-lg px-3 py-2 transition {{ $isSettingsRoute && $activeTab === 'log' ? 'bg-white/15 text-smash-lime font-semibold' : 'text-shuttle-cream/75 hover:bg-white/10 hover:text-shuttle-cream' }}"
    >
        <span class="h-1.5 w-1.5 rounded-full {{ $isSettingsRoute && $activeTab === 'log' ? 'bg-smash-lime' : 'bg-shuttle-cream/40' }}"></span>
        <span>Log Aktivitas</span>
    </a>
@endcan
