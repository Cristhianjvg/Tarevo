<?php

namespace App\Modules\Operaciones\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTareaBitacoraRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nota' => ['nullable', 'required_without:foto', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nota.required_without' => 'Escribe la nota que quieres agregar a la bitácora.',
            'foto.image' => 'Selecciona una imagen válida.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'foto.max' => 'La foto no puede superar los 5 MB.',
            'foto.uploaded' => 'No se pudo subir la foto. Selecciona una imagen de hasta 5 MB.',
        ];
    }
}
