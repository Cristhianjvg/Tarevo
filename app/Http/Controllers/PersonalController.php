<?php

namespace App\Http\Controllers;

use App\Models\Personal;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonalController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        $personal = Personal::with('usuario')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->paginate(15);

        return view('personal.index', compact('personal'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        Personal::create($this->validarPersonal($request));

        return redirect()->route('personal.index')->with('success', 'Persona agregada al personal.');
    }

    public function update(Request $request, Personal $personal): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        $datos = $this->validarPersonal($request);

        if (! $datos['activo'] && $personal->usuario?->is($request->user())) {
            return back()->withInput()->withErrors(['activo' => 'No puedes desactivarte a ti mismo.']);
        }

        $personal->update($datos);

        return redirect()->route('personal.index')->with('success', 'Persona actualizada exitosamente.');
    }

    public function destroy(Request $request, Personal $personal): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        if ($personal->usuario()->exists()) {
            return redirect()->route('personal.index')
                ->with('error', 'No se puede eliminar: la persona tiene un usuario. Elimina primero su usuario.');
        }

        try {
            $personal->delete();
        } catch (QueryException) {
            return redirect()->route('personal.index')
                ->with('error', 'No se puede eliminar: la persona tiene rutinas asignadas. Puedes desactivarla.');
        }

        return redirect()->route('personal.index')->with('success', 'Persona eliminada exitosamente.');
    }

    /**
     * @return array{nombre: string, cargo: string|null, telefono: string|null, activo: bool}
     */
    private function validarPersonal(Request $request): array
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'cargo' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
        ]);

        return [...$datos, 'activo' => $request->boolean('activo')];
    }
}
