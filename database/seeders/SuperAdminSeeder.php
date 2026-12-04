<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $username = trim((string) env('SEED_ADMIN_USERNAME', ''));
        $password = (string) env('SEED_ADMIN_PASSWORD', '');
        $nama = trim((string) env('SEED_ADMIN_NAMA', 'Admin Utama'));

        if ($username === '' || $password === '') {
            throw new RuntimeException(
                'SEED_ADMIN_USERNAME dan SEED_ADMIN_PASSWORD wajib diisi di berkas .env sebelum menjalankan SuperAdminSeeder.'
            );
        }

        User::query()->updateOrCreate(
            ['username' => strtolower($username)],
            [
                'kode_user' => 'USR-01',
                'nama' => $nama !== '' ? $nama : 'Admin Utama',
                'password' => $password,
                'role' => Role::SuperAdmin,
                'status' => StatusAkun::Aktif,
                'must_change_password' => true,
            ]
        );
    }
}
