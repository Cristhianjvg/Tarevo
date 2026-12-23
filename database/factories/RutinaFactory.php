<?php

namespace Database\Factories;

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Rutina;
use App\Modules\Operaciones\Models\TipoTarea;
use App\Modules\Personal\Models\Personal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rutina>
 */
class RutinaFactory extends Factory
{
    protected $model = Rutina::class;

    /**
     * Define the model's default state: todos los días a las 08:00.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'instalacion_id' => Instalacion::factory(),
            'tipo_tarea_id' => TipoTarea::factory(),
            'creada_por_user_id' => User::factory(),
            'asignada_a_personal_id' => Personal::factory(),
            'nombre' => fake()->unique()->sentence(3),
            'descripcion' => fake()->sentence(),
            'frecuencia' => 'diaria',
            'intervalo' => 1,
            'dias_semana' => null,
            'hora_programada' => '08:00',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'prioridad' => 'media',
            'duracion_minutos' => 45,
            'activa' => true,
        ];
    }

    /**
     * Repeat only from Monday to Friday.
     */
    public function deLunesAViernes(): static
    {
        return $this->state(fn (array $attributes) => [
            'dias_semana' => [0, 1, 2, 3, 4],
        ]);
    }

    /**
     * Stop generating tasks.
     */
    public function inactiva(): static
    {
        return $this->state(fn (array $attributes) => [
            'activa' => false,
        ]);
    }
}
