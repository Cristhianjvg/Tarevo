<?php

namespace App\Modules\Operaciones\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operaciones\Http\Requests\StoreInstalacionRequest;
use App\Modules\Operaciones\Http\Requests\UpdateInstalacionRequest;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Services\InstalacionService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InstalacionController extends Controller
{
    public function __construct(private InstalacionService $instalacionService) {}

    public function index(): View
    {
        return view('instalaciones.index', $this->instalacionService->getAll());
    }

    public function store(StoreInstalacionRequest $request): RedirectResponse
    {
        $this->instalacionService->create($request->validated());

        return redirect()->route('instalaciones.index')->with('success', 'Instalación creada exitosamente.');
    }

    public function update(UpdateInstalacionRequest $request, Instalacion $instalacion): RedirectResponse
    {
        $this->instalacionService->update($instalacion, $request->validated());

        return redirect()->route('instalaciones.index')->with('success', 'Instalación actualizada exitosamente.');
    }

    public function destroy(Instalacion $instalacion): RedirectResponse
    {
        try {
            $this->instalacionService->delete($instalacion);
        } catch (QueryException) {
            return redirect()->route('instalaciones.index')
                ->with('error', 'No se puede eliminar: la instalación tiene tareas o rutinas asociadas.');
        }

        return redirect()->route('instalaciones.index')->with('success', 'Instalación eliminada exitosamente.');
    }
}
