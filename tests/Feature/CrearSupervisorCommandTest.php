<?php

use App\Modules\Configuracion\Models\Rol;
use App\Modules\Configuracion\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * @param  array{nombre?: string, username?: string, email?: string, password?: string, password_confirmation?: string}  $respuestas
 */
function crearSupervisor(array $respuestas = []): mixed
{
    $respuestas = [
        'nombre' => 'Ana Torres',
        'username' => 'ana_torres',
        'email' => 'ana@tarevo.test',
        'password' => 'clave-segura',
        'password_confirmation' => 'clave-segura',
        ...$respuestas,
    ];

    return test()->artisan('tarevo:crear-supervisor')
        ->expectsQuestion('Nombre completo', $respuestas['nombre'])
        ->expectsQuestion('Nombre de usuario', $respuestas['username'])
        ->expectsQuestion('Correo electrónico', $respuestas['email'])
        ->expectsQuestion('Contraseña (mínimo 8 caracteres)', $respuestas['password'])
        ->expectsQuestion('Repite la contraseña', $respuestas['password_confirmation']);
}

test('it creates a supervisor user', function () {
    crearSupervisor()
        ->expectsOutputToContain('Supervisor ana@tarevo.test creado correctamente.')
        ->assertSuccessful();

    $usuario = User::where('email', 'ana@tarevo.test')->firstOrFail();

    expect($usuario->nombre)->toBe('Ana Torres')
        ->and($usuario->username)->toBe('ana_torres')
        ->and(Hash::check('clave-segura', $usuario->password))->toBeTrue()
        ->and($usuario->esSupervisor())->toBeTrue();
});

test('it creates the supervisor role when it does not exist', function () {
    expect(Rol::where('slug', 'supervisor')->exists())->toBeFalse();

    crearSupervisor()->assertSuccessful();

    expect(Rol::where('slug', 'supervisor')->count())->toBe(1);
});

test('it reuses the existing supervisor role', function () {
    $rol = Rol::create([
        'nombre' => 'Supervisor',
        'slug' => 'supervisor',
        'descripcion' => 'Supervisa la gestión de las instalaciones.',
    ]);

    crearSupervisor()->assertSuccessful();

    expect(Rol::where('slug', 'supervisor')->count())->toBe(1)
        ->and(User::where('email', 'ana@tarevo.test')->firstOrFail()->roles->first()->id)->toBe($rol->id);
});

test('it fails when the passwords do not match', function () {
    crearSupervisor(['password_confirmation' => 'otra-clave'])
        ->expectsOutputToContain('Las contraseñas no coinciden.')
        ->assertFailed();

    expect(User::count())->toBe(0);
});

test('it fails when the password is too short', function () {
    crearSupervisor(['password' => 'corta', 'password_confirmation' => 'corta'])
        ->expectsOutputToContain('La contraseña debe tener al menos 8 caracteres.')
        ->assertFailed();

    expect(User::count())->toBe(0);
});

test('it fails when the email is already taken', function () {
    User::factory()->create(['email' => 'ana@tarevo.test']);

    crearSupervisor()
        ->expectsOutputToContain('Ya existe un usuario con ese correo electrónico.')
        ->assertFailed();

    expect(User::count())->toBe(1);
});

test('it fails when the email is invalid', function () {
    crearSupervisor(['email' => 'no-es-un-correo'])
        ->expectsOutputToContain('El correo electrónico no es válido.')
        ->assertFailed();

    expect(User::count())->toBe(0);
});
