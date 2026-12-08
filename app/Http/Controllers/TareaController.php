<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarEstadoTareaRequest;
use App\Http\Requests\ListarTareasRequest;
use App\Http\Requests\StoreTareaRequest;
use App\Http\Requests\UpdateTareaRequest;
use App\Models\Tarea;
use App\Services\TareaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TareaController extends Controller
{
    public function __construct(private TareaService $tareaService) {}

    public function index(ListarTareasRequest $request): View
    {
        $fecha = $request->boolean('sin_fecha')
            ? null
            : ($request->date('fecha', '!Y-m-d') ?? today());

        return view('tareas.index', $this->tareaService->getAll($fecha));
    }

    public function store(StoreTareaRequest $request): RedirectResponse
    {
        $this->tareaService->create($request->validated(), $request->user());

        return redirect()->route('tareas.index')->with('success', 'Tarea creada exitosamente.');
    }

    public function update(UpdateTareaRequest $request, Tarea $tarea): RedirectResponse
    {
        $this->tareaService->update($tarea, $request->validated(), $request->user());

        return redirect()->route('tareas.index')->with('success', 'Tarea actualizada exitosamente.');
    }

    public function cambiarEstado(CambiarEstadoTareaRequest $request, Tarea $tarea): RedirectResponse
    {
        $estado = $request->validated('estado');

        $this->tareaService->cambiarEstado($tarea, $estado, $request->user());

        return back()->with('success', "Tarea «{$tarea->titulo}» marcada como ".mb_strtolower(Tarea::ESTADOS[$estado]).'.');
    }

    public function destroy(Tarea $tarea): RedirectResponse
    {
        $this->tareaService->delete($tarea);

        return redirect()->route('tareas.index')->with('success', 'Tarea eliminada exitosamente.');
    }
}
