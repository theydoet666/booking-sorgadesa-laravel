@extends('layouts.admin')

@section('title', 'Wajib Ganti Kata Sandi')

@section('content')
    <div class="mx-auto max-w-lg">
        <x-glass-card>
            <div class="flex items-center gap-3 pb-4 border-b border-chalk-line">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-status-pending/20 text-[#9A5B0B]">
                    <i data-lucide="key-round" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="font-serif text-xl font-bold text-court-green">Ganti Kata Sandi</h2>
                    <p class="text-xs text-net-charcoal/70">Anda wajib mengganti kata sandi sementara sebelum melanjutkan.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4">
                @csrf

                <div x-data="{ show: false }">
                    <label for="force_password_lama" class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Kata Sandi Lama</label>
                    <div class="relative">
                        <input id="force_password_lama" name="password_lama" :type="show ? 'text' : 'password'" required class="w-full rounded-xl border border-chalk-line bg-white px-3.5 py-2.5 pr-10 text-sm focus:border-court-green focus:outline-none">
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-2.5 flex items-center text-net-charcoal/60">
                            <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
                            <i x-show="show" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <div x-data="{ show: false }">
                    <label for="force_password" class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="force_password" name="password" :type="show ? 'text' : 'password'" required class="w-full rounded-xl border border-chalk-line bg-white px-3.5 py-2.5 pr-10 text-sm focus:border-court-green focus:outline-none">
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-2.5 flex items-center text-net-charcoal/60">
                            <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
                            <i x-show="show" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-net-charcoal/60">Minimal 8 karakter, mengandung minimal 1 huruf besar dan 1 angka.</p>
                </div>

                <div x-data="{ show: false }">
                    <label for="force_password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-net-charcoal/80 mb-1">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="force_password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" required class="w-full rounded-xl border border-chalk-line bg-white px-3.5 py-2.5 pr-10 text-sm focus:border-court-green focus:outline-none">
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-2.5 flex items-center text-net-charcoal/60">
                            <i x-show="!show" data-lucide="eye" class="w-4 h-4"></i>
                            <i x-show="show" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full rounded-xl bg-court-green px-4 py-2.5 text-sm font-semibold text-shuttle-cream hover:bg-court-green/90 transition">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        </x-glass-card>
    </div>
@endsection
