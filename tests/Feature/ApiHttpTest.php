<?php

use App\Modules\Configuracion\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('HTTP session endpoints authenticate and revoke the current session', function () {
    $usuario = User::factory()->create();
    $this->getJson(route('api.v1.sesion.show'))
        ->assertOk()->assertJsonPath('autenticado', false)
        ->assertJsonStructure(['csrf_token']);

    $this->postJson(route('api.v1.sesion.store'), [
        'email' => $usuario->email, 'password' => 'password',
    ])->assertOk()->assertJsonPath('data.id', $usuario->id)
        ->assertJsonStructure(['data' => ['id', 'nombre'], 'csrf_token'])
        ->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.email');
    $this->assertAuthenticatedAs($usuario);

    $this->deleteJson(route('api.v1.sesion.destroy'))->assertOk();
    $this->assertGuest();
    $this->getJson(route('api.v1.tareas.index'))->assertUnauthorized();
});

test('HTTP login rejects invalid credentials without authenticating', function () {
    $usuario = User::factory()->create();

    $this->postJson(route('api.v1.sesion.store'), [
        'email' => $usuario->email, 'password' => 'incorrecta',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->assertGuest();
});

test('HTTP tasks require authentication', function () {
    $this->getJson(route('api.v1.tareas.index'))->assertUnauthorized();
});

test('HTTP task listing only includes the authenticated persons tasks', function (bool $supervisor) {
    $usuario = $supervisor ? User::factory()->supervisor()->create() : User::factory()->create();
    $otro = User::factory()->create();
    $propia = crearTarea($usuario, [
        'titulo' => 'Mi tarea', 'programada_para' => today(),
        'asignada_a_personal_id' => $usuario->personal_id,
    ]);
    crearTarea($otro, [
        'titulo' => 'Tarea de otra persona', 'programada_para' => today(),
        'asignada_a_personal_id' => $otro->personal_id,
    ]);
    crearTarea($usuario, ['titulo' => 'Sin asignar', 'programada_para' => today()]);

    $this->actingAs($usuario)->getJson(route('api.v1.tareas.index', [
        'asignada_a_personal_id' => $otro->personal_id,
    ]))->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $propia->id)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonMissingPath('data.0.creada_por_user_id')
        ->assertJsonMissingPath('data.0.responsable')
        ->assertJsonStructure(['data' => [['id', 'titulo', 'estado', 'instalacion', 'tipo_tarea']], 'links', 'meta']);
})->with([false, true]);

test('HTTP task listing supports undated tasks and rejects invalid dates', function () {
    $usuario = User::factory()->create();
    $tarea = crearTarea($usuario, ['asignada_a_personal_id' => $usuario->personal_id]);

    $this->actingAs($usuario)->getJson(route('api.v1.tareas.index', ['sin_fecha' => 1]))
        ->assertOk()->assertJsonPath('data.0.id', $tarea->id);
    $this->getJson(route('api.v1.tareas.index', ['fecha' => '2026-02-30']))
        ->assertUnprocessable()->assertJsonValidationErrors('fecha');
});

test('HTTP login preserves CSRF protection outside the test bypass', function () {
    $entorno = app()->environment();
    app()->instance('env', 'local');
    try {
        $this->postJson(route('api.v1.sesion.store'), [])->assertStatus(419);
    } finally {
        app()->instance('env', $entorno);
    }
});

test('HTTP task pagination counts only the authenticated persons tasks', function () {
    $usuario = User::factory()->create();
    for ($numero = 1; $numero <= 16; $numero++) {
        crearTarea($usuario, [
            'titulo' => sprintf('Mi tarea %02d', $numero),
            'programada_para' => today(),
            'asignada_a_personal_id' => $usuario->personal_id,
        ]);
    }
    crearTarea($usuario, ['titulo' => 'Sin asignación', 'programada_para' => today()]);

    $this->actingAs($usuario)->getJson(route('api.v1.tareas.index', ['page' => 2]))
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.titulo', 'Mi tarea 16')
        ->assertJsonPath('meta.total', 16)
        ->assertJsonPath('meta.per_page', 15)
        ->assertJsonPath('meta.current_page', 2);
});

test('HTTP login accepts a valid session CSRF token', function () {
    $usuario = User::factory()->create();
    $entorno = app()->environment();
    app()->instance('env', 'local');
    try {
        $this->withSession(['_token' => 'csrf-de-prueba'])
            ->withHeader('X-CSRF-TOKEN', 'csrf-de-prueba')
            ->postJson(route('api.v1.sesion.store'), [
                'email' => $usuario->email, 'password' => 'password',
            ])->assertOk()->assertJsonPath('data.id', $usuario->id);
        $this->assertAuthenticatedAs($usuario);
    } finally {
        app()->instance('env', $entorno);
    }
});

test('HTTP login returns JSON instead of redirecting an existing session', function () {
    $actual = User::factory()->create();
    $otro = User::factory()->create();

    $this->actingAs($actual)->postJson(route('api.v1.sesion.store'), [
        'email' => $otro->email, 'password' => 'password',
    ])->assertConflict()->assertJsonPath('message', 'Ya tienes una sesión iniciada. Ciérrala antes de entrar con otra cuenta.');
    $this->assertAuthenticatedAs($actual);
});

test('HTTP session identifies the current person without exposing account credentials', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->getJson(route('api.v1.sesion.show'))
        ->assertOk()->assertJsonPath('autenticado', true)
        ->assertJsonPath('usuario.id', $usuario->id)
        ->assertJsonPath('usuario.personal_id', $usuario->personal_id)
        ->assertJsonMissingPath('usuario.password')
        ->assertJsonMissingPath('usuario.email');
});
