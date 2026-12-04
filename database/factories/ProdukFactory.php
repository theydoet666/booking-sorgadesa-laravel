<?php

namespace Database\Factories;

use App\Enums\KategoriProduk;
use App\Enums\StatusAkun;
use App\Models\Produk;
use App\Support\KodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produk>
 */
class ProdukFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_produk' => KodeGenerator::produk($this->faker->unique()->numberBetween(100, 9999)),
            'kategori' => KategoriProduk::Minuman,
            'nama_produk' => $this->faker->words(2, true),
            'harga_jual' => 10000,
            'harga_modal' => 7000,
            'stok' => 25,
            'satuan' => 'Pcs',
            'status' => StatusAkun::Aktif,
        ];
    }
}
