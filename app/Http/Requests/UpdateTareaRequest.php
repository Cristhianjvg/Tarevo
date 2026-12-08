<?php

namespace App\Http\Requests;

use App\Models\Tarea;
use Illuminate\Validation\Rule;

class UpdateTareaRequest extends StoreTareaRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'estado' => ['required', Rule::in(array_keys(Tarea::ESTADOS))],
        ];
    }
}
