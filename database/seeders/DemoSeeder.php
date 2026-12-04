<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        if (User::query()->where('username', 'kasir.demo')->exists()) {
            return;
        }

        $randomPassword = Str::password(12, letters: true, numbers: true, symbols: false);

        User::query()->create([
            'kode_user' => 'USR-02',
            'nama' => 'Kasir Demo',
            'username' => 'kasir.demo',
            'password' => $randomPassword,
            'role' => Role::Kasir,
            'status' => StatusAkun::Aktif,
            'must_change_password' => true,
        ]);

        $this->command?->info("Demo Kasir dibuat: username=kasir.demo | sandi sementara={$randomPassword}");
    }
}
