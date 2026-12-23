<?php

namespace Database\Factories;

use App\Modules\Configuracion\Models\Rol;
use App\Modules\Configuracion\Models\User;
use App\Modules\Personal\Models\Personal;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'personal_id' => Personal::factory(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Give the user the supervisor role.
     */
    public function supervisor(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->roles()->attach(Rol::firstOrCreate(
                ['slug' => 'supervisor'],
                ['nombre' => 'Supervisor', 'descripcion' => 'Supervisa la gestión de las instalaciones.'],
            ));
        });
    }

    /**
     * Give the user the operations manager role.
     */
    public function encargadoOperativo(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->roles()->attach(Rol::firstOrCreate(
                ['slug' => 'encargado_operativo'],
                ['nombre' => 'Encargado operativo', 'descripcion' => 'Gestiona las tareas operativas.'],
            ));
        });
    }
}
