<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LogKategori;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password_lama' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ], [
            'password_lama.required' => 'Kata sandi lama wajib diisi.',
            'password_lama.current_password' => 'Kata sandi lama tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

        ActivityLogger::log(
            'Ganti Kata Sandi',
            "Staf {$user->nama} ({$user->username}) mengganti kata sandi.",
            LogKategori::Auth,
            $user
        );

        if (str_contains((string) url()->previous(), '/admin/password')) {
            return redirect()->route('admin.dashboard')
                ->with('success', 'Kata sandi berhasil diperbarui.');
        }

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
