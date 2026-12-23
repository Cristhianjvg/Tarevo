<?php

namespace App\Modules\Operaciones\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operaciones\Http\Requests\CrearTareaDesdeRutinaRequest;
use App\Modules\Operaciones\Http\Requests\StoreRutinaRequest;
use App\Modules\Operaciones\Http\Requests\UpdateRutinaRequest;
use App\Modules\Operaciones\Models\Rutina;
use App\Modules\Operaciones\Services\RutinaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RutinaController extends Controller
{
    public function __construct(private RutinaService $rutinaService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        return view('rutinas.index', [
            ...$this->rutinaService->getAll(),
            'fechaTareaInicial' => today()->toDateString(),
        ]);
    }

    public function store(StoreRutinaRequest $request): RedirectResponse
    {
        $this->rutinaService->create($request->datos(), $request->user()->id);

        return redirect()->route('rutinas.index')->with('success', 'Rutina creada exitosamente.');
    }

    public function update(UpdateRutinaRequest $request, Rutina $rutina): RedirectResponse
    {
        $this->rutinaService->update($rutina, $request->datos());

        return redirect()->route('rutinas.index')->with('success', 'Rutina actualizada exitosamente.');
    }

    public function destroy(Request $request, Rutina $rutina): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        $this->rutinaService->delete($rutina);

        return redirect()->route('rutinas.index')
            ->with('success', 'Rutina eliminada. Las tareas que ya generó se conservan.');
    }

    /**
     * Crea a mano una tarea a partir de la rutina, incluso si está inactiva.
     */
    public function crearTarea(CrearTareaDesdeRutinaRequest $request, Rutina $rutina): RedirectResponse
    {
        $fecha = $request->fecha();

        $tarea = $this->rutinaService->crearTarea($rutina, $fecha, $request->validated('hora'), $request->user()->id);

        return back()->with('success', "Tarea «{$tarea->titulo}» creada para el {$fecha->format('d/m/Y')}.");
    }
}
