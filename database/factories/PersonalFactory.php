<?php

namespace Database\Factories;

use App\Modules\Personal\Models\Personal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Personal>
 */
class PersonalFactory extends Factory
{
    protected $model = Personal::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'cargo' => fake()->jobTitle(),
            'telefono' => fake()->numerify('09########'),
            'activo' => true,
        ];
    }

    /**
     * Indicate that the person no longer works here.
     */
    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'activo' => false,
        ]);
    }
}
