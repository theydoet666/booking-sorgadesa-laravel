<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use App\Support\KodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_user' => KodeGenerator::user($this->faker->unique()->numberBetween(10, 9999)),
            'nama' => $this->faker->name(),
            'username' => strtolower($this->faker->unique()->userName()),
            'password' => static::$password ??= Hash::make(Str::random(16)),
            'role' => Role::Kasir,
            'status' => StatusAkun::Aktif,
            'must_change_password' => false,
            'last_login_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn (): array => [
            'role' => Role::SuperAdmin,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'role' => Role::Admin,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (): array => [
            'status' => StatusAkun::Nonaktif,
        ]);
    }
}
