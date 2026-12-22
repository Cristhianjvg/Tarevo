<?php

namespace App\Modules\Configuracion\Http\Requests;

use App\Modules\Personal\PublicApi\PersonalApi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless($this->user()->esSupervisor(), 403);

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $usuario = $this->route('usuario');

        $reglas = [
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($usuario)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($usuario)],
            'password' => [$usuario ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
        ];

        if (! $usuario) {
            $reglas['personal_id'] = ['required', 'integer', PersonalApi::reglaExiste(), Rule::unique('users', 'personal_id')];
        }

        return $reglas;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'personal_id.required' => 'Selecciona la persona del personal a la que pertenece el usuario.',
            'personal_id.unique' => 'Esa persona ya tiene un usuario.',
            'roles.required' => 'Selecciona al menos un rol.',
        ];
    }
}
