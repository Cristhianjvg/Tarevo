<?php

namespace App\Modules\Operaciones\Http\Requests;

use App\Modules\Operaciones\Models\Tarea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoTareaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in(array_keys(Tarea::ESTADOS))],
        ];
    }
}
