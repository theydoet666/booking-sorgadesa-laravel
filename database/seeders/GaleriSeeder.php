<?php

namespace Database\Seeders;

use App\Enums\StatusAkun;
use App\Models\Galeri;
use Illuminate\Database\Seeder;

class GaleriSeeder extends Seeder
{
    public function run(): void
    {
        if (Galeri::query()->exists()) {
            return;
        }

        $items = [
            ['url_foto' => 'https://placehold.co/800x600/1B4A3F/F7F4EC?text=Lapangan+Utama', 'judul' => 'Lapangan Utama Karpet Vinyl', 'urutan' => 1, 'status' => StatusAkun::Aktif],
            ['url_foto' => 'https://placehold.co/800x600/B98B4E/F7F4EC?text=Pencahayaan+LED', 'judul' => 'Pencahayaan LED Anti-Silau', 'urutan' => 2, 'status' => StatusAkun::Aktif],
            ['url_foto' => 'https://placehold.co/800x600/22261F/C9DB4A?text=Area+Tunggu+Kantin', 'judul' => 'Area Tunggu & Kantin POS', 'urutan' => 3, 'status' => StatusAkun::Aktif],
            ['url_foto' => 'https://placehold.co/800x600/1B4A3F/C9DB4A?text=Turnamen+Desa', 'judul' => 'Turnamen Badminton Desa Belega', 'urutan' => 4, 'status' => StatusAkun::Aktif],
        ];

        foreach ($items as $item) {
            Galeri::query()->create($item);
        }
    }
}
