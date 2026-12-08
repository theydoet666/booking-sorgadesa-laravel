<?php

namespace App\Services;

use App\Enums\LogKategori;
use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use App\Support\KodeGenerator;
use App\Support\UniqueRetry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffService
{
    /**
     * @param  array{nama: string, username: string, role: Role}  $data
     * @return array{user: User, plainPassword: string}
     */
    public function create(array $data, User $actor): array
    {
        $plainPassword = $this->generateStrongPassword();

        $user = UniqueRetry::run('uq_users_kode', fn (): User => DB::transaction(function () use ($data, $plainPassword): User {
            $maxNum = (int) (User::query()
                ->selectRaw('COALESCE(MAX(CAST(SUBSTRING(kode_user, 5) AS UNSIGNED)), 0) as max_num')
                ->lockForUpdate()
                ->value('max_num') ?? 0);

            return User::query()->create([
                'kode_user' => KodeGenerator::user($maxNum + 1),
                'nama' => trim($data['nama']),
                'username' => strtolower(trim($data['username'])),
                'password' => $plainPassword,
                'role' => $data['role'],
                'status' => StatusAkun::Aktif,
                'must_change_password' => true,
            ]);
        }, 3));

        ActivityLogger::log(
            'Tambah Staf',
            "Staf {$user->kode_user} ({$user->username}) dengan peran {$user->role->value} ditambahkan.",
            LogKategori::Pengaturan,
            $actor
        );

        return ['user' => $user, 'plainPassword' => $plainPassword];
    }

    public function toggleStatus(User $target, User $actor): User
    {
        $next = $target->status === StatusAkun::Aktif ? StatusAkun::Nonaktif : StatusAkun::Aktif;

        if ($next === StatusAkun::Nonaktif && $target->isSuperAdmin()) {
            $activeSuperAdmins = User::query()
                ->where('role', Role::SuperAdmin->value)
                ->where('status', StatusAkun::Aktif->value)
                ->count();

            if ($activeSuperAdmins <= 1) {
                throw ValidationException::withMessages([
                    'staf' => ['Tidak dapat menonaktifkan satu-satunya Super Admin yang aktif.'],
                ]);
            }
        }

        $target->update(['status' => $next]);

        ActivityLogger::log(
            'Ubah Status Staf',
            "Status staf {$target->username} diubah menjadi {$next->value}.",
            LogKategori::Pengaturan,
            $actor
        );

        return $target->fresh() ?? $target;
    }

    public function toggleMustChangePassword(User $target, User $actor): User
    {
        $next = ! $target->must_change_password;
        $target->update(['must_change_password' => $next]);

        ActivityLogger::log(
            'Ubah Kewajiban Ganti Sandi',
            "Status must_change_password untuk {$target->username} diubah menjadi ".($next ? 'ya' : 'tidak').'.',
            LogKategori::Pengaturan,
            $actor
        );

        return $target->fresh() ?? $target;
    }

    public function resetPassword(User $target, User $actor): string
    {
        $plainPassword = $this->generateStrongPassword();

        $target->update([
            'password' => $plainPassword,
            'must_change_password' => true,
        ]);

        ActivityLogger::log(
            'Reset Kata Sandi Staf',
            "Kata sandi sementara untuk {$target->username} direset oleh Super Admin.",
            LogKategori::Pengaturan,
            $actor
        );

        return $plainPassword;
    }

    public function updateRole(User $target, Role $newRole, User $actor): User
    {
        if (! $actor->isSuperAdmin()) {
            throw ValidationException::withMessages([
                'role' => ['Hanya Super Admin yang dapat mengubah peran akun.'],
            ]);
        }

        if ($target->isSuperAdmin() && $newRole !== Role::SuperAdmin) {
            $activeSuperAdmins = User::query()
                ->where('role', Role::SuperAdmin->value)
                ->where('status', StatusAkun::Aktif->value)
                ->count();

            if ($activeSuperAdmins <= 1) {
                throw ValidationException::withMessages([
                    'role' => ['Tidak dapat menurunkan peran satu-satunya Super Admin yang aktif.'],
                ]);
            }
        }

        $target->update(['role' => $newRole]);

        ActivityLogger::log(
            'Ubah Peran Staf',
            "Peran staf {$target->username} diubah menjadi {$newRole->value}.",
            LogKategori::Pengaturan,
            $actor
        );

        return $target->fresh() ?? $target;
    }

    public function generateStrongPassword(): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';

        return Str::password(10, letters: true, numbers: true, symbols: false)
            .$upper[random_int(0, strlen($upper) - 1)]
            .$digits[random_int(0, strlen($digits) - 1)];
    }
}
