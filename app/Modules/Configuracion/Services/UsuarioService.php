<?php

namespace App\Modules\Configuracion\Services;

use App\Modules\Configuracion\Models\Rol;
use App\Modules\Configuracion\Models\User;
use App\Modules\Personal\Models\Personal;
use Illuminate\Support\Facades\DB;

class UsuarioService
{
    /** @return array<string, mixed> */
    public function getAll(): array
    {
        $usuarios = User::with(['personal', 'roles'])
            ->orderBy(Personal::select('nombre')->whereColumn('personal.id', 'users.personal_id'))
            ->paginate(15);

        return [
            'usuarios' => $usuarios,
            'roles' => Rol::orderBy('nombre')->get(['id', 'nombre']),
            'personalSinUsuario' => Personal::activo()->whereNotIn('id', User::select('personal_id'))->orderBy('nombre')->get(['id', 'nombre']),
        ];
    }

    /** @param array{personal_id: int, username: string, email: string, password: string, roles: array<int, int>} $datos */
    public function create(array $datos): User
    {
        return DB::transaction(function () use ($datos): User {
            $usuario = User::create([
                'personal_id' => $datos['personal_id'],
                'username' => $datos['username'],
                'email' => $datos['email'],
                'password' => $datos['password'],
            ]);

            $usuario->roles()->attach($datos['roles']);

            return $usuario;
        });
    }

    /** @param array{username: string, email: string, password?: string|null, roles: array<int, int>} $datos */
    public function update(User $usuario, array $datos, User $actor): bool
    {
        $rolSupervisorId = Rol::where('slug', 'supervisor')->value('id');

        if ($usuario->is($actor) && ! in_array($rolSupervisorId, $datos['roles'])) {
            return false;
        }

        DB::transaction(function () use ($usuario, $datos): void {
            $usuario->username = $datos['username'];
            $usuario->email = $datos['email'];

            if (! empty($datos['password'])) {
                $usuario->password = $datos['password'];
            }

            $usuario->save();
            $usuario->roles()->sync($datos['roles']);
        });

        return true;
    }

    public function delete(User $usuario, User $actor): bool
    {
        if ($usuario->is($actor)) {
            return false;
        }

        $usuario->delete();

        return true;
    }

    /** @param array{nombre: string, username: string, email: string, password: string} $datos */
    public function crearSupervisor(array $datos): User
    {
        return DB::transaction(function () use ($datos): User {
            $rolSupervisor = Rol::firstOrCreate(
                ['slug' => 'supervisor'],
                [
                    'nombre' => 'Supervisor',
                    'descripcion' => 'Supervisa la gestión de las instalaciones.',
                ],
            );

            $personal = Personal::create(['nombre' => $datos['nombre']]);

            return $this->create([
                ...$datos,
                'personal_id' => $personal->id,
                'roles' => [$rolSupervisor->id],
            ]);
        });
    }
}
