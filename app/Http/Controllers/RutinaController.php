<?php

namespace App\Http\Controllers;

use App\Models\Instalacion;
use App\Models\Personal;
use App\Models\Rutina;
use App\Models\Tarea;
use App\Models\TipoTarea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RutinaController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        $rutinas = Rutina::with(['responsable', 'instalacion', 'tipoTarea'])
            ->orderByDesc('activa')
            ->orderByRaw('hora_programada is null')
            ->orderBy('hora_programada')
            ->orderBy('nombre')
            ->paginate(15);

        return view('rutinas.index', [
            'rutinas' => $rutinas,
            'instalaciones' => Instalacion::orderBy('nombre')->get(['id', 'nombre']),
            'tiposTarea' => TipoTarea::orderBy('nombre')->get(['id', 'nombre']),
            'responsables' => Personal::activo()->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        Rutina::create([
            ...$this->validarRutina($request),
            'creada_por_user_id' => $request->user()->id,
        ]);

        return redirect()->route('rutinas.index')->with('success', 'Rutina creada exitosamente.');
    }

    public function update(Request $request, Rutina $rutina): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        $rutina->update($this->validarRutina($request, $rutina));

        return redirect()->route('rutinas.index')->with('success', 'Rutina actualizada exitosamente.');
    }

    public function destroy(Request $request, Rutina $rutina): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        $rutina->delete();

        return redirect()->route('rutinas.index')
            ->with('success', 'Rutina eliminada. Las tareas que ya generó se conservan.');
    }

    /**
     * Crea a mano una tarea a partir de la rutina, incluso si está inactiva.
     */
    public function crearTarea(Request $request, Rutina $rutina): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarOperacion(), 403);

        $datos = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora' => ['nullable', 'date_format:H:i'],
        ]);

        $fecha = Carbon::createFromFormat('!Y-m-d', $datos['fecha']);

        if ($rutina->responsable && ! $rutina->responsable->activo) {
            throw ValidationException::withMessages([
                'fecha' => 'El responsable de la rutina está inactivo. Edita la rutina y asigna a otra persona.',
            ]);
        }

        if ($rutina->tieneTareaPara($fecha)) {
            throw ValidationException::withMessages([
                'fecha' => 'Esta rutina ya tiene una tarea para ese día.',
            ]);
        }

        $rutina->crearTarea($fecha, $datos['hora'] ?? null, $request->user());

        return back()->with('success', "Tarea «{$rutina->nombre}» creada para el {$fecha->format('d/m/Y')}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validarRutina(Request $request, ?Rutina $rutina = null): array
    {
        $datos = $request->validate([
            'nombre' => [
                'required', 'string', 'max:255',
                Rule::unique('rutinas')->where('instalacion_id', $request->integer('instalacion_id'))->ignore($rutina),
            ],
            'descripcion' => ['nullable', 'string'],
            'instalacion_id' => ['required', 'integer', Rule::exists('instalaciones', 'id')],
            'tipo_tarea_id' => ['required', 'integer', Rule::exists('tipos_tarea', 'id')],
            'asignada_a_personal_id' => ['required', 'integer', Rule::exists('personal', 'id')->where('activo', true)],
            'prioridad' => ['required', Rule::in(array_keys(Tarea::PRIORIDADES))],
            'duracion_minutos' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'frecuencia' => ['required', Rule::in(array_keys(Rutina::FRECUENCIAS))],
            'intervalo' => ['required', 'integer', 'min:1', 'max:365'],
            'dias_semana' => ['nullable', 'array', 'required_if:frecuencia,semanal'],
            'dias_semana.*' => ['integer', Rule::in(array_keys(Rutina::DIAS_SEMANA))],
            'dia_mes' => ['nullable', 'integer', 'min:1', 'max:31', 'required_if:frecuencia,mensual,anual'],
            'mes' => ['nullable', 'integer', 'min:1', 'max:12', 'required_if:frecuencia,anual'],
            'hora_programada' => ['nullable', 'date_format:H:i'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ], [
            'nombre.unique' => 'Ya existe una rutina con ese nombre en la instalación.',
            'asignada_a_personal_id.required' => 'Selecciona al responsable de la rutina.',
            'asignada_a_personal_id.exists' => 'Selecciona una persona activa del personal.',
            'dias_semana.required_if' => 'Selecciona al menos un día de la semana.',
            'dia_mes.required_if' => 'Indica el día del mes.',
            'mes.required_if' => 'Indica el mes.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ]);

        $datos['dias_semana'] = array_map('intval', $datos['dias_semana'] ?? []) ?: null;
        $datos['activa'] = $request->boolean('activa');

        return $datos;
    }
}
