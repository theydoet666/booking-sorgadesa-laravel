<?php

namespace Database\Factories;

use App\Enums\StatusAkun;
use App\Models\Galeri;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Galeri>
 */
class GaleriFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'url_foto' => 'https://placehold.co/800x600?text=Sorga+Desa+Belega',
            'judul' => $this->faker->sentence(3),
            'urutan' => $this->faker->numberBetween(1, 10),
            'status' => StatusAkun::Aktif,
        ];
    }
}
