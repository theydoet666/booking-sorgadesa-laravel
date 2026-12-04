<?php

namespace Database\Factories;

use App\Enums\PlatformTestimoni;
use App\Enums\StatusPublikasi;
use App\Models\Testimoni;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimoni>
 */
class TestimoniFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => $this->faker->name(),
            'platform' => PlatformTestimoni::GoogleMaps,
            'avatar_url' => null,
            'rating' => 5,
            'komentar' => $this->faker->sentence(10),
            'urutan' => $this->faker->numberBetween(1, 10),
            'status' => StatusPublikasi::Aktif,
        ];
    }
}
