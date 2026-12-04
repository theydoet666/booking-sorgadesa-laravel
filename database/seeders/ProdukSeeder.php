<?php

namespace Database\Seeders;

use App\Enums\KategoriProduk;
use App\Enums\StatusAkun;
use App\Models\Produk;
use Illuminate\Database\Seeder;

class ProdukSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'kode_produk' => 'PRD-0001',
                'kategori' => KategoriProduk::Bola,
                'nama_produk' => 'Kok Yonex Mavis 350',
                'harga_jual' => 15000,
                'harga_modal' => 12000,
                'stok' => 50,
                'satuan' => 'Pcs',
                'status' => StatusAkun::Aktif,
            ],
            [
                'kode_produk' => 'PRD-0002',
                'kategori' => KategoriProduk::Minuman,
                'nama_produk' => 'Pocari Sweat 500ml',
                'harga_jual' => 8000,
                'harga_modal' => 6000,
                'stok' => 30,
                'satuan' => 'Botol',
                'status' => StatusAkun::Aktif,
            ],
            [
                'kode_produk' => 'PRD-0003',
                'kategori' => KategoriProduk::Minuman,
                'nama_produk' => 'Aqua 600ml',
                'harga_jual' => 4000,
                'harga_modal' => 2000,
                'stok' => 100,
                'satuan' => 'Botol',
                'status' => StatusAkun::Aktif,
            ],
            [
                'kode_produk' => 'PRD-0004',
                'kategori' => KategoriProduk::Makanan,
                'nama_produk' => 'Snack Kacang Bali',
                'harga_jual' => 10000,
                'harga_modal' => 7500,
                'stok' => 25,
                'satuan' => 'Bungkus',
                'status' => StatusAkun::Aktif,
            ],
        ];

        foreach ($products as $product) {
            Produk::query()->updateOrCreate(
                ['kode_produk' => $product['kode_produk']],
                $product
            );
        }
    }
}
