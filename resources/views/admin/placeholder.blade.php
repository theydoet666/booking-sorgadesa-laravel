@extends('layouts.admin')

@section('title', $title ?? 'Dashboard')

@section('content')
    <x-glass-card>
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-serif text-xl font-bold text-court-green">{{ $title ?? 'Dashboard' }}</h2>
                <p class="mt-1 text-sm text-net-charcoal/70">{{ $description ?? 'Halaman ini siap diimplementasikan pada fase berikutnya.' }}</p>
            </div>
            <x-badge variant="success">Aktif</x-badge>
        </div>
    </x-glass-card>
@endsection
