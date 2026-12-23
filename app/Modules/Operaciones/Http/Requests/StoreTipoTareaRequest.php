<?php

namespace App\Modules\Operaciones\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTipoTareaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => [
                'required', 'string', 'max:255',
                Rule::unique('tipos_tarea', 'nombre')->ignore($this->route('tipoTarea')),
            ],
            'descripcion' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un tipo de tarea con ese nombre.',
        ];
    }
}
