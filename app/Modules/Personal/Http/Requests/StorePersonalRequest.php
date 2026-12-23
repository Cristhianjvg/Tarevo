<?php

namespace App\Modules\Personal\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePersonalRequest extends FormRequest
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
            'nombre' => ['required', 'string', 'max:255'],
            'cargo' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        return [...$this->validated(), 'activo' => $this->boolean('activo')];
    }
}
