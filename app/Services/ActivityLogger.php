<?php

namespace App\Services;

use App\Enums\LogKategori;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(
        string $aksi,
        ?string $detail = null,
        LogKategori $kategori = LogKategori::System,
        ?User $actor = null,
        ?string $userNama = null,
        ?string $ipAddress = null,
    ): LogAktivitas {
        $resolvedUser = $actor ?? Auth::user();
        $resolvedNama = $userNama ?? ($resolvedUser instanceof User ? $resolvedUser->nama : 'Sistem');
        $resolvedIp = $ipAddress ?? (app()->runningInConsole() ? null : request()->ip());

        return LogAktivitas::query()->create([
            'user_id' => $resolvedUser instanceof User ? $resolvedUser->id : null,
            'user_nama' => $resolvedNama,
            'aksi' => $aksi,
            'kategori' => $kategori,
            'detail' => $detail,
            'ip_address' => $resolvedIp,
            'created_at' => now(),
        ]);
    }
}
