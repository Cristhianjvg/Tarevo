<?php

namespace App\Modules\Operaciones\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operaciones\Http\Requests\StoreTipoTareaRequest;
use App\Modules\Operaciones\Http\Requests\UpdateTipoTareaRequest;
use App\Modules\Operaciones\Models\TipoTarea;
use App\Modules\Operaciones\Services\TipoTareaService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TipoTareaController extends Controller
{
    public function __construct(private TipoTareaService $tipoTareaService) {}

    public function index(): View
    {
        return view('tipos-tarea.index', $this->tipoTareaService->getAll());
    }

    public function store(StoreTipoTareaRequest $request): RedirectResponse
    {
        $this->tipoTareaService->create($request->validated());

        return redirect()->route('tipos-tarea.index')->with('success', 'Tipo de tarea creado exitosamente.');
    }

    public function update(UpdateTipoTareaRequest $request, TipoTarea $tipoTarea): RedirectResponse
    {
        $this->tipoTareaService->update($tipoTarea, $request->validated());

        return redirect()->route('tipos-tarea.index')->with('success', 'Tipo de tarea actualizado exitosamente.');
    }

    public function destroy(TipoTarea $tipoTarea): RedirectResponse
    {
        try {
            $this->tipoTareaService->delete($tipoTarea);
        } catch (QueryException) {
            return redirect()->route('tipos-tarea.index')
                ->with('error', 'No se puede eliminar: el tipo de tarea tiene tareas o rutinas asociadas.');
        }

        return redirect()->route('tipos-tarea.index')->with('success', 'Tipo de tarea eliminado exitosamente.');
    }
}
