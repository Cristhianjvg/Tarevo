<?php

namespace App\Modules\Operaciones\Http\Requests;

use App\Modules\Configuracion\PublicApi\UsuariosApi;
use Illuminate\Foundation\Http\FormRequest;

class StoreInstalacionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'user_id' => ['required', UsuariosApi::reglaExiste()],
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'direccion' => ['nullable', 'string', 'max:350'],
        ];
    }
}
