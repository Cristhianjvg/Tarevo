<?php

namespace App\Modules\Operaciones\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operaciones\Http\Requests\CambiarEstadoTareaRequest;
use App\Modules\Operaciones\Http\Requests\ListarTareasRequest;
use App\Modules\Operaciones\Http\Requests\StoreTareaRequest;
use App\Modules\Operaciones\Http\Requests\UpdateTareaRequest;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Services\TareaService;
use App\Modules\Operaciones\Tareas\DTOs\CrearTareaData;
use DateTimeImmutable;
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
        $datos = $request->validated();
        $fecha = $request->date('programada_para');

        $this->tareaService->create(new CrearTareaData(
            titulo: $datos['titulo'],
            instalacionId: (int) $datos['instalacion_id'],
            tipoTareaId: (int) $datos['tipo_tarea_id'],
            prioridad: $datos['prioridad'],
            responsableId: (int) $datos['asignada_a_personal_id'],
            descripcion: $datos['descripcion'] ?? null,
            programadaPara: $fecha === null ? null : DateTimeImmutable::createFromInterface($fecha),
            duracionMinutos: isset($datos['duracion_minutos']) ? (int) $datos['duracion_minutos'] : null,
        ), $request->user()->id);

        return redirect()->route('tareas.index')->with('success', 'Tarea creada exitosamente.');
    }

    public function update(UpdateTareaRequest $request, Tarea $tarea): RedirectResponse
    {
        $this->tareaService->update($tarea, $request->validated(), $request->user()->id);

        return redirect()->route('tareas.index')->with('success', 'Tarea actualizada exitosamente.');
    }

    public function cambiarEstado(CambiarEstadoTareaRequest $request, Tarea $tarea): RedirectResponse
    {
        $estado = $request->validated('estado');

        $this->tareaService->cambiarEstado($tarea, $estado, $request->user()->id);

        return back()->with('success', "Tarea «{$tarea->titulo}» marcada como ".mb_strtolower(Tarea::ESTADOS[$estado]).'.');
    }

    public function destroy(Tarea $tarea): RedirectResponse
    {
        $this->tareaService->delete($tarea);

        return redirect()->route('tareas.index')->with('success', 'Tarea eliminada exitosamente.');
    }
}
