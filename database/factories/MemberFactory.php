<?php

namespace Database\Factories;

use App\Enums\StatusAkun;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => $this->faker->name(),
            'no_hp' => '0812'.$this->faker->numerify('########'),
            'tipe_member' => 'Reguler',
            'tanggal_daftar' => now()->toDateString(),
            'status' => StatusAkun::Aktif,
        ];
    }
}
