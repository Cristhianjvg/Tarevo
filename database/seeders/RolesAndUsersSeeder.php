<?php

namespace Database\Seeders;

use App\Modules\Configuracion\Models\Rol;
use App\Modules\Configuracion\Models\User;
use App\Modules\Personal\Models\Personal;
use Illuminate\Database\Seeder;
use RuntimeException;

class RolesAndUsersSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SEEDER_PASSWORD');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException(
                'Define SEEDER_PASSWORD en el entorno antes de ejecutar este seeder.'
            );
        }

        $this->call(RolesSeeder::class);

        foreach (Rol::query()->get() as $role) {
            $user = User::firstOrNew(['email' => "{$role->slug}@example.test"]);

            if (! $user->exists) {
                $user->fill([
                    'personal_id' => Personal::create(['nombre' => "Usuario {$role->nombre}"])->id,
                    'username' => "usuario_{$role->slug}",
                    'password' => $password,
                ])->save();
            }

            $user->roles()->syncWithoutDetaching([$role->id]);
        }
    }
}
