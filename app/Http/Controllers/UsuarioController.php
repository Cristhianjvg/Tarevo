<?php

namespace App\Http\Controllers;

use App\Models\Personal;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->esSupervisor(), 403);

        $usuarios = User::with(['personal', 'roles'])
            ->orderBy(Personal::select('nombre')->whereColumn('personal.id', 'users.personal_id'))
            ->paginate(15);

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'roles' => Rol::orderBy('nombre')->get(['id', 'nombre']),
            'personalSinUsuario' => Personal::activo()->whereDoesntHave('usuario')->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->esSupervisor(), 403);

        $datos = $this->validarUsuario($request);

        $usuario = User::create([
            'personal_id' => $datos['personal_id'],
            'username' => $datos['username'],
            'email' => $datos['email'],
            'password' => $datos['password'],
        ]);

        $usuario->roles()->attach($datos['roles']);

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado exitosamente.');
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        abort_unless($request->user()->esSupervisor(), 403);

        $datos = $this->validarUsuario($request, $usuario);
        $rolSupervisorId = Rol::where('slug', 'supervisor')->value('id');

        if ($usuario->is($request->user()) && ! in_array($rolSupervisorId, $datos['roles'])) {
            return back()->withInput()->withErrors(['roles' => 'No puedes quitarte el rol de supervisor.']);
        }

        $usuario->username = $datos['username'];
        $usuario->email = $datos['email'];

        if (! empty($datos['password'])) {
            $usuario->password = $datos['password'];
        }

        $usuario->save();
        $usuario->roles()->sync($datos['roles']);

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado exitosamente.');
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        abort_unless($request->user()->esSupervisor(), 403);

        if ($usuario->is($request->user())) {
            return redirect()->route('usuarios.index')->with('error', 'No puedes eliminar tu propio usuario.');
        }

        try {
            $usuario->delete();
        } catch (QueryException) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No se puede eliminar: el usuario creó tareas o rutinas.');
        }

        return redirect()->route('usuarios.index')->with('success', 'Usuario eliminado. La persona sigue en el personal.');
    }

    /**
     * Al editar no se cambia la persona del usuario: la cuenta es suya.
     *
     * @return array{personal_id?: int, username: string, email: string, password?: string|null, roles: array<int, int>}
     */
    private function validarUsuario(Request $request, ?User $usuario = null): array
    {
        $reglas = [
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($usuario)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($usuario)],
            'password' => [$usuario ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
        ];

        if (! $usuario) {
            $reglas['personal_id'] = ['required', 'integer', Rule::exists('personal', 'id'), Rule::unique('users', 'personal_id')];
        }

        return $request->validate($reglas, [
            'personal_id.required' => 'Selecciona la persona del personal a la que pertenece el usuario.',
            'personal_id.unique' => 'Esa persona ya tiene un usuario.',
            'roles.required' => 'Selecciona al menos un rol.',
        ]);
    }
}
