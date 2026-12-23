<?php

namespace App\Modules\Operaciones\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListarTareasRequest extends FormRequest
{
    protected $redirectRoute = 'tareas.index';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'sin_fecha' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fecha.date_format' => 'Selecciona una fecha válida.',
            'sin_fecha.boolean' => 'El filtro de tareas sin fecha no es válido.',
        ];
    }
}
