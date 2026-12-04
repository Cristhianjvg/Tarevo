<?php

namespace Database\Factories;

use App\Models\Instalacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Instalacion>
 */
class InstalacionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nombre' => 'Sala de '.fake()->unique()->word(),
            'descripcion' => null,
            'direccion' => null,
        ];
    }
}
