<?php

namespace App\Http\Controllers;

use App\Models\TipoTarea;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TipoTareaController extends Controller
{
    public function index(): View
    {
        $tiposTarea = TipoTarea::withCount('tareas')
            ->orderBy('nombre')
            ->paginate(15);

        return view('tipos-tarea.index', compact('tiposTarea'));
    }

    public function store(Request $request): RedirectResponse
    {
        TipoTarea::create($this->validarTipoTarea($request));

        return redirect()->route('tipos-tarea.index')->with('success', 'Tipo de tarea creado exitosamente.');
    }

    public function update(Request $request, TipoTarea $tipoTarea): RedirectResponse
    {
        $tipoTarea->update($this->validarTipoTarea($request, $tipoTarea));

        return redirect()->route('tipos-tarea.index')->with('success', 'Tipo de tarea actualizado exitosamente.');
    }

    public function destroy(TipoTarea $tipoTarea): RedirectResponse
    {
        try {
            $tipoTarea->delete();
        } catch (QueryException) {
            return redirect()->route('tipos-tarea.index')
                ->with('error', 'No se puede eliminar: el tipo de tarea tiene tareas o rutinas asociadas.');
        }

        return redirect()->route('tipos-tarea.index')->with('success', 'Tipo de tarea eliminado exitosamente.');
    }

    /**
     * @return array{nombre: string, descripcion: ?string}
     */
    private function validarTipoTarea(Request $request, ?TipoTarea $tipoTarea = null): array
    {
        return $request->validate([
            'nombre' => [
                'required', 'string', 'max:255',
                Rule::unique('tipos_tarea', 'nombre')->ignore($tipoTarea),
            ],
            'descripcion' => ['nullable', 'string'],
        ], [
            'nombre.unique' => 'Ya existe un tipo de tarea con ese nombre.',
        ]);
    }
}
