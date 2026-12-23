<?php

namespace App\Modules\Personal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Personal\Http\Requests\StorePersonalRequest;
use App\Modules\Personal\Http\Requests\UpdatePersonalRequest;
use App\Modules\Personal\Models\Personal;
use App\Modules\Personal\Services\PersonalService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonalController extends Controller
{
    public function __construct(private PersonalService $personalService) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        return view('personal.index', $this->personalService->getAll());
    }

    public function store(StorePersonalRequest $request): RedirectResponse
    {
        $this->personalService->create($request->datos());

        return redirect()->route('personal.index')->with('success', 'Persona agregada al personal.');
    }

    public function update(UpdatePersonalRequest $request, Personal $personal): RedirectResponse
    {
        if (! $this->personalService->update($personal, $request->datos(), $request->user()->personal_id)) {
            return back()->withInput()->withErrors(['activo' => 'No puedes desactivarte a ti mismo.']);
        }

        return redirect()->route('personal.index')->with('success', 'Persona actualizada exitosamente.');
    }

    public function destroy(Request $request, Personal $personal): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        try {
            if (! $this->personalService->delete($personal)) {
                return redirect()->route('personal.index')
                    ->with('error', 'No se puede eliminar: la persona tiene un usuario. Elimina primero su usuario.');
            }
        } catch (QueryException) {
            return redirect()->route('personal.index')
                ->with('error', 'No se puede eliminar: la persona tiene rutinas asignadas. Puedes desactivarla.');
        }

        return redirect()->route('personal.index')->with('success', 'Persona eliminada exitosamente.');
    }
}
