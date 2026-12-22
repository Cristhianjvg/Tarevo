<?php

namespace Database\Factories;

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Instalacion>
 */
class InstalacionFactory extends Factory
{
    protected $model = Instalacion::class;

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
