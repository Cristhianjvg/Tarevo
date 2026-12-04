<?php

namespace App\Http\Controllers;

use App\Models\Tarea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TareaBitacoraController extends Controller
{
    public function index(Tarea $tarea): View
    {
        $tarea->load(['instalacion', 'responsable']);

        return view('tareas.bitacora', [
            'tarea' => $tarea,
            'bitacoras' => $tarea->bitacoras()
                ->with('usuario.personal:id,nombre')
                ->latest()
                ->latest('id')
                ->get(),
        ]);
    }

    public function store(Request $request, Tarea $tarea): RedirectResponse
    {
        $nota = $request->validate([
            'nota' => ['required', 'string', 'max:2000'],
        ], [
            'nota.required' => 'Escribe la nota que quieres agregar a la bitácora.',
        ])['nota'];

        $tarea->bitacoras()->create([
            'user_id' => $request->user()->id,
            'nota' => $nota,
        ]);

        return redirect()->route('tareas.bitacora.index', $tarea)->with('success', 'Nota agregada a la bitácora.');
    }
}
