<?php

use App\Modules\Configuracion\Models\User;
use App\Modules\Configuracion\PublicApi\UsuariosApi;
use App\Modules\Configuracion\Services\UsuarioService;
use App\Modules\Personal\Models\Personal;
use App\Modules\Personal\PublicApi\PersonalApi;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('the public directory excludes inactive staff and returns independent snapshots', function () {
    $activa = Personal::factory()->create(['nombre' => 'Ana Torres']);
    $inactiva = Personal::factory()->inactivo()->create();

    $personas = PersonalApi::listado(true);
    $snapshot = PersonalApi::buscar($activa->id);
    $activa->update(['nombre' => 'Ana Pérez']);

    expect(array_map(fn ($persona) => $persona->id, $personas))->toBe([$activa->id]);
    expect($snapshot->nombre)->toBe('Ana Torres');
    expect(PersonalApi::buscar($activa->id)->nombre)->toBe('Ana Pérez');
    expect(PersonalApi::buscar($inactiva->id)->activo)->toBeFalse();
    expect(PersonalApi::buscar(999999))->toBeNull();
});

test('the public account directory exposes names without authentication data', function () {
    $persona = Personal::factory()->create(['nombre' => 'Carlos Sotomayor']);
    $usuario = User::factory()->create(['personal_id' => $persona->id]);

    $datos = UsuariosApi::porIds([$usuario->id, 999999]);

    expect(array_keys($datos))->toBe([$usuario->id]);
    expect((array) $datos[$usuario->id])->toBe([
        'id' => $usuario->id,
        'nombre' => 'Carlos Sotomayor',
        'personalId' => $persona->id,
    ]);
});

test('supervisor creation rolls back the person when account persistence fails', function () {
    User::creating(static function (): never {
        throw new RuntimeException('Fallo de cuenta de prueba.');
    });

    expect(fn () => app(UsuarioService::class)->crearSupervisor([
        'nombre' => 'Persona de prueba',
        'username' => 'supervisor-prueba',
        'email' => 'supervisor@example.test',
        'password' => 'clave-de-prueba',
    ]))->toThrow(RuntimeException::class, 'Fallo de cuenta de prueba.');

    $this->assertDatabaseCount('personal', 0);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('roles', 0);
});
