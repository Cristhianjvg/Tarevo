<?php

namespace App\Modules\Operaciones\Http\Requests;

use App\Modules\Operaciones\Models\Rutina;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Personal\PublicApi\PersonalApi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRutinaRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless($this->user()->puedeGestionarOperacion(), 403);

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => [
                'required', 'string', 'max:255',
                Rule::unique('rutinas')->where('instalacion_id', $this->integer('instalacion_id'))->ignore($this->route('rutina')),
            ],
            'descripcion' => ['nullable', 'string'],
            'instalacion_id' => ['required', 'integer', Rule::exists('instalaciones', 'id')],
            'tipo_tarea_id' => ['required', 'integer', Rule::exists('tipos_tarea', 'id')],
            'asignada_a_personal_id' => ['required', 'integer', PersonalApi::reglaExiste(true)],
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
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe una rutina con ese nombre en la instalación.',
            'asignada_a_personal_id.required' => 'Selecciona al responsable de la rutina.',
            'asignada_a_personal_id.exists' => 'Selecciona una persona activa del personal.',
            'dias_semana.required_if' => 'Selecciona al menos un día de la semana.',
            'dia_mes.required_if' => 'Indica el día del mes.',
            'mes.required_if' => 'Indica el mes.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $datos = $this->validated();
        $datos['dias_semana'] = array_map('intval', $datos['dias_semana'] ?? []) ?: null;
        $datos['activa'] = $this->boolean('activa');

        return $datos;
    }
}
