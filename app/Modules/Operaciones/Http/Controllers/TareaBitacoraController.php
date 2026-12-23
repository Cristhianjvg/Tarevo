<?php

namespace App\Modules\Operaciones\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operaciones\Http\Requests\StoreTareaBitacoraRequest;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Models\TareaBitacora;
use App\Modules\Operaciones\Services\TareaBitacoraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TareaBitacoraController extends Controller
{
    public function __construct(private TareaBitacoraService $tareaBitacoraService) {}

    public function index(Tarea $tarea): View
    {
        return view('tareas.bitacora', $this->tareaBitacoraService->getAll($tarea));
    }

    public function store(StoreTareaBitacoraRequest $request, Tarea $tarea): RedirectResponse
    {
        $foto = $request->validated('foto');
        $this->tareaBitacoraService->create($tarea, $request->user()->id, $request->validated('nota'), $foto);

        return redirect()->route('tareas.bitacora.index', $tarea)
            ->with('success', $foto ? 'Foto de evidencia agregada a la bitácora.' : 'Nota agregada a la bitácora.');
    }

    public function foto(Tarea $tarea, TareaBitacora $bitacora): StreamedResponse
    {
        $ruta = $bitacora->foto_evidencia;
        $disco = Storage::disk('local');

        abort_unless($ruta && $disco->exists($ruta), 404);

        return $disco->response($ruta, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
