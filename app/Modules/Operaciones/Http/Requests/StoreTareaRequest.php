<?php

namespace App\Modules\Operaciones\Http\Requests;

use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Personal\PublicApi\PersonalApi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTareaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'instalacion_id' => ['required', 'integer', Rule::exists('instalaciones', 'id')],
            'tipo_tarea_id' => ['required', 'integer', Rule::exists('tipos_tarea', 'id')],
            'asignada_a_personal_id' => ['required', 'integer', PersonalApi::reglaExiste(true)],
            'prioridad' => ['required', Rule::in(array_keys(Tarea::PRIORIDADES))],
            'duracion_minutos' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'programada_para' => ['nullable', 'date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'asignada_a_personal_id.required' => 'Selecciona al responsable de la tarea.',
            'asignada_a_personal_id.exists' => 'Selecciona una persona activa del personal.',
        ];
    }
}
