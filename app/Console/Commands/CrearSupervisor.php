<?php

namespace App\Console\Commands;

use App\Models\Personal;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('tarevo:crear-supervisor')]
#[Description('Agrega una persona al personal y le crea un usuario con el rol de supervisor (por ejemplo, el primero en producción)')]
class CrearSupervisor extends Command
{
    public function handle(): int
    {
        $datos = [
            'nombre' => text(label: 'Nombre completo', required: true),
            'username' => text(label: 'Nombre de usuario', required: true),
            'email' => text(label: 'Correo electrónico', required: true),
            'password' => password(label: 'Contraseña (mínimo 8 caracteres)', required: true),
            'password_confirmation' => password(label: 'Repite la contraseña', required: true),
        ];

        $validador = Validator::make($datos, [
            'nombre' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'username.unique' => 'Ya existe un usuario con ese nombre de usuario.',
            'email.email' => 'El correo electrónico no es válido.',
            'email.unique' => 'Ya existe un usuario con ese correo electrónico.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $usuario = DB::transaction(function () use ($datos): User {
            $rolSupervisor = Rol::firstOrCreate(
                ['slug' => 'supervisor'],
                [
                    'nombre' => 'Supervisor',
                    'descripcion' => 'Supervisa la gestión de las instalaciones.',
                ],
            );

            $personal = Personal::create(['nombre' => $datos['nombre']]);

            $usuario = User::create([
                'personal_id' => $personal->id,
                'username' => $datos['username'],
                'email' => $datos['email'],
                'password' => $datos['password'],
            ]);

            $usuario->roles()->attach($rolSupervisor->id);

            return $usuario;
        });

        $this->info("Supervisor {$usuario->email} creado correctamente.");

        return self::SUCCESS;
    }
}
