<?php

namespace Database\Seeders;

use App\Enums\PlatformTestimoni;
use App\Enums\StatusPublikasi;
use App\Models\Testimoni;
use Illuminate\Database\Seeder;

class TestimoniSeeder extends Seeder
{
    public function run(): void
    {
        if (Testimoni::query()->exists()) {
            return;
        }

        $items = [
            [
                'nama' => 'I Made Arya',
                'platform' => PlatformTestimoni::GoogleMaps,
                'rating' => 5,
                'komentar' => 'Lapangannya bersih, karpetnya empuk, dan pencahayaan nyaman untuk main malam.',
                'urutan' => 1,
                'status' => StatusPublikasi::Aktif,
            ],
            [
                'nama' => 'Putu Sinta',
                'platform' => PlatformTestimoni::Instagram,
                'rating' => 5,
                'komentar' => 'Booking online gampang banget, langsung kelihatan slot kosongnya tanpa perlu tanya-tanya.',
                'urutan' => 2,
                'status' => StatusPublikasi::Aktif,
            ],
            [
                'nama' => 'Komang Budi',
                'platform' => PlatformTestimoni::Facebook,
                'rating' => 5,
                'komentar' => 'Harga bersahabat, parkir luas, dan minuman dingin selalu tersedia di kantin.',
                'urutan' => 3,
                'status' => StatusPublikasi::Aktif,
            ],
        ];

        foreach ($items as $item) {
            Testimoni::query()->create($item);
        }
    }
}
