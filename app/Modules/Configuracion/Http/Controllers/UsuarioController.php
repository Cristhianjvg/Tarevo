<?php

namespace App\Modules\Configuracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Configuracion\Http\Requests\StoreUsuarioRequest;
use App\Modules\Configuracion\Http\Requests\UpdateUsuarioRequest;
use App\Modules\Configuracion\Models\User;
use App\Modules\Configuracion\Services\UsuarioService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function __construct(private UsuarioService $usuarioService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->esSupervisor(), 403);

        return view('usuarios.index', $this->usuarioService->getAll());
    }

    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        $this->usuarioService->create($request->validated());

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado exitosamente.');
    }

    public function update(UpdateUsuarioRequest $request, User $usuario): RedirectResponse
    {
        if (! $this->usuarioService->update($usuario, $request->validated(), $request->user())) {
            return back()->withInput()->withErrors(['roles' => 'No puedes quitarte el rol de supervisor.']);
        }

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado exitosamente.');
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        abort_unless($request->user()->esSupervisor(), 403);

        try {
            if (! $this->usuarioService->delete($usuario, $request->user())) {
                return redirect()->route('usuarios.index')->with('error', 'No puedes eliminar tu propio usuario.');
            }
        } catch (QueryException) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No se puede eliminar: el usuario creó tareas o rutinas.');
        }

        return redirect()->route('usuarios.index')->with('success', 'Usuario eliminado. La persona sigue en el personal.');
    }
}
