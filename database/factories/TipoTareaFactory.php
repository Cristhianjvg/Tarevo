<?php

namespace Database\Factories;

use App\Modules\Operaciones\Models\TipoTarea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TipoTarea>
 */
class TipoTareaFactory extends Factory
{
    protected $model = TipoTarea::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(2, true),
            'descripcion' => fake()->sentence(),
        ];
    }
}
