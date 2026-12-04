<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function store(Request $request, StaffService $staffService): RedirectResponse
    {
        Gate::authorize('manage-staff');

        $request->merge(['username' => strtolower(trim((string) $request->input('username', '')))]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:2', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $result = $staffService->create([
            'nama' => (string) $validated['nama'],
            'username' => (string) $validated['username'],
            'role' => Role::from((string) $validated['role']),
        ], $actor);

        return redirect()
            ->route('admin.settings.index', ['tab' => 'staf'])
            ->with('temp_password_info', "Akun {$result['user']->username} berhasil dibuat. Sandi sementara (tampil sekali): {$result['plainPassword']}");
    }

    public function toggleStatus(User $user, StaffService $staffService): RedirectResponse
    {
        Gate::authorize('manage-staff');

        /** @var User $actor */
        $actor = Auth::user();
        $updated = $staffService->toggleStatus($user, $actor);

        return redirect()
            ->route('admin.settings.index', ['tab' => 'staf'])
            ->with('success', "Status {$updated->username} diubah menjadi {$updated->status->value}.");
    }

    public function toggleMustChange(User $user, StaffService $staffService): RedirectResponse
    {
        Gate::authorize('manage-staff');

        /** @var User $actor */
        $actor = Auth::user();
        $staffService->toggleMustChangePassword($user, $actor);

        return redirect()
            ->route('admin.settings.index', ['tab' => 'staf'])
            ->with('success', "Pengaturan ganti sandi untuk {$user->username} diperbarui.");
    }

    public function resetPassword(User $user, StaffService $staffService): RedirectResponse
    {
        Gate::authorize('manage-staff');

        /** @var User $actor */
        $actor = Auth::user();
        $plainPassword = $staffService->resetPassword($user, $actor);

        return redirect()
            ->route('admin.settings.index', ['tab' => 'staf'])
            ->with('temp_password_info', "Sandi baru untuk {$user->username} (tampil sekali): {$plainPassword}");
    }
}
