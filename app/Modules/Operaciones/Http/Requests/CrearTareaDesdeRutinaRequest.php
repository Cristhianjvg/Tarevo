<?php

namespace App\Modules\Operaciones\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class CrearTareaDesdeRutinaRequest extends FormRequest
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
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function fecha(): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $this->validated('fecha'));
    }
}
