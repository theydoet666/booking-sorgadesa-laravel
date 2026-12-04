@extends('layouts.admin')

@section('title', 'Pengaturan Sistem')

@section('content')
    <div class="space-y-5">
        @if (session('temp_password_info'))
            <div class="rounded-2xl border border-status-pending/50 bg-status-pending/15 px-4 py-3 text-sm text-[#7A4908] font-mono">
                {{ session('temp_password_info') }}
            </div>
        @endif

        @include('admin.settings.tabs.' . $tab)
    </div>
@endsection
