<?php

namespace Database\Factories;

use App\Enums\MetodeBayar;
use App\Models\TransaksiPos;
use App\Support\KodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransaksiPos>
 */
class TransaksiPosFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggal = now()->toDateString();

        return [
            'kode_transaksi' => KodeGenerator::transaksi($tanggal),
            'tanggal' => now(),
            'booking_id' => null,
            'total_belanja' => 20000,
            'metode_bayar' => MetodeBayar::Tunai,
            'user_id' => null,
            'kasir_nama' => 'Kasir Demo',
            'nama_konsumen' => null,
        ];
    }
}
