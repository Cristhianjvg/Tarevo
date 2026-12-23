<?php

namespace Database\Seeders;

use App\Modules\Configuracion\Models\Rol;
use Illuminate\Database\Seeder;

/**
 * Roles que la aplicación necesita. Seguro en producción: no crea usuarios
 * y se puede correr varias veces.
 */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'nombre' => 'Supervisor',
                'slug' => 'supervisor',
                'descripcion' => 'Supervisa la gestión de las instalaciones.',
            ],
            [
                'nombre' => 'Encargado operativo',
                'slug' => 'encargado_operativo',
                'descripcion' => 'Gestiona las tareas operativas.',
            ],
        ];

        foreach ($roles as $roleData) {
            Rol::updateOrCreate(
                ['slug' => $roleData['slug']],
                [
                    'nombre' => $roleData['nombre'],
                    'descripcion' => $roleData['descripcion'],
                ],
            );
        }
    }
}
