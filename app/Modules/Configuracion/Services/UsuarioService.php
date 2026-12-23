<?php

namespace App\Modules\Configuracion\Services;

use App\Modules\Configuracion\Models\Rol;
use App\Modules\Configuracion\Models\User;
use App\Modules\Personal\PublicApi\PersonalApi;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UsuarioService
{
    /** @return array<string, mixed> */
    public function getAll(): array
    {
        $personas = PersonalApi::listado();
        $pagina = Paginator::resolveCurrentPage();
        $ocupados = User::pluck('personal_id')->all();
        $seleccion = PersonalApi::paginaPorNombre($ocupados, 15, $pagina);
        $posiciones = array_flip($seleccion['ids']);
        $registros = User::with('roles')->whereIn('personal_id', $seleccion['ids'])->get()
            ->sortBy(fn (User $usuario): int => $posiciones[$usuario->personal_id])->values();
        $usuarios = new LengthAwarePaginator($registros, $seleccion['total'], 15, $pagina, [
            'path' => Paginator::resolveCurrentPath(),
        ]);
        $porId = [];
        foreach ($personas as $persona) {
            $porId[$persona->id] = $persona;
        }
        $usuarios->getCollection()->each(fn ($usuario) => $usuario->setRelation('personal', $porId[$usuario->personal_id] ?? null));

        return [
            'usuarios' => $usuarios,
            'roles' => Rol::orderBy('nombre')->get(['id', 'nombre']),
            'personalSinUsuario' => collect(array_values(array_filter($personas, fn ($persona) => $persona->activo && ! in_array($persona->id, $ocupados, true)))),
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
                $usuario->setRememberToken(Str::random(60));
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

            $personalId = PersonalApi::crearPersona($datos['nombre']);

            return $this->create([
                ...$datos,
                'personal_id' => $personalId,
                'roles' => [$rolSupervisor->id],
            ]);
        });
    }
}
