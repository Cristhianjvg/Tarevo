<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTareaBitacoraRequest;
use App\Models\Tarea;
use App\Services\TareaBitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TareaBitacoraController extends Controller
{
    public function __construct(private TareaBitacoraService $tareaBitacoraService) {}

    public function index(Tarea $tarea): View
    {
        return view('tareas.bitacora', $this->tareaBitacoraService->getAll($tarea));
    }

    public function store(StoreTareaBitacoraRequest $request, Tarea $tarea): RedirectResponse
    {
        $this->tareaBitacoraService->create($tarea, $request->user(), $request->validated('nota'));

        return redirect()->route('tareas.bitacora.index', $tarea)->with('success', 'Nota agregada a la bitácora.');
    }
}
