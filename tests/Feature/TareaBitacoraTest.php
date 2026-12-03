<?php

use App\Models\Instalacion;
use App\Models\Rol;
use App\Models\Tarea;
use App\Models\TareaBitacora;
use App\Models\TipoTarea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['nombre' => 'Ana Torres']);
});

test('guests cannot see or write a task log', function () {
    $tarea = crearTarea($this->user);

    $this->get(route('tareas.bitacora.index', $tarea))->assertRedirect(route('login'));
    $this->post(route('tareas.bitacora.store', $tarea), ['nota' => 'Hola'])->assertRedirect(route('login'));

    expect(TareaBitacora::count())->toBe(0);
});

test('a note can be added to a task log', function () {
    $tarea = crearTarea($this->user);

    $response = $this->actingAs($this->user)
        ->post(route('tareas.bitacora.store', $tarea), ['nota' => 'Se cambió el breaker del tablero 2.']);

    $response->assertRedirect(route('tareas.bitacora.index', $tarea));
    $response->assertSessionHas('success', 'Nota agregada a la bitácora.');
    expect($tarea->bitacoras()->sole())
        ->user_id->toBe($this->user->id)
        ->nota->toBe('Se cambió el breaker del tablero 2.')
        ->estado_anterior->toBeNull()
        ->estado_nuevo->toBeNull();
});

test('a note is required', function () {
    $tarea = crearTarea($this->user);

    $this->actingAs($this->user)
        ->post(route('tareas.bitacora.store', $tarea), ['nota' => ''])
        ->assertSessionHasErrors(['nota' => 'Escribe la nota que quieres agregar a la bitácora.']);

    expect(TareaBitacora::count())->toBe(0);
});

test('a note cannot exceed 2000 characters', function () {
    $tarea = crearTarea($this->user);

    $this->actingAs($this->user)
        ->post(route('tareas.bitacora.store', $tarea), ['nota' => str_repeat('a', 2001)])
        ->assertSessionHasErrors('nota');

    expect(TareaBitacora::count())->toBe(0);
});

test('the quick status action is recorded in the log', function () {
    $tarea = crearTarea($this->user);

    $this->actingAs($this->user)
        ->patch(route('tareas.estado', $tarea), ['estado' => 'en_progreso']);

    expect($tarea->bitacoras()->sole())
        ->user_id->toBe($this->user->id)
        ->estado_anterior->toBe('pendiente')
        ->estado_nuevo->toBe('en_progreso');
});

test('editing a task records the status only when it changes', function (string $estadoNuevo, int $entradas) {
    $rol = Rol::create(['nombre' => 'Encargado operativo', 'slug' => 'encargado_operativo']);
    $this->user->roles()->attach($rol);
    $tarea = crearTarea($this->user, ['asignada_a_user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->put(route('tareas.update', $tarea), [
            'titulo' => 'Limpiar graderías',
            'instalacion_id' => $tarea->instalacion_id,
            'tipo_tarea_id' => $tarea->tipo_tarea_id,
            'asignada_a_user_id' => $this->user->id,
            'estado' => $estadoNuevo,
        ])
        ->assertSessionHasNoErrors();

    expect($tarea->bitacoras()->count())->toBe($entradas);
})->with([
    'status unchanged' => ['pendiente', 0],
    'status changed' => ['completada', 1],
]);

test('creating a task opens its log', function () {
    $rol = Rol::create(['nombre' => 'Encargado operativo', 'slug' => 'encargado_operativo']);
    $this->user->roles()->attach($rol);
    $instalacion = Instalacion::create(['user_id' => $this->user->id, 'nombre' => 'Coliseo']);

    $this->actingAs($this->user)
        ->post(route('tareas.store'), [
            'titulo' => 'Pintar fachada',
            'instalacion_id' => $instalacion->id,
            'tipo_tarea_id' => TipoTarea::factory()->create()->id,
            'asignada_a_user_id' => $this->user->id,
        ])
        ->assertSessionHasNoErrors();

    expect(Tarea::sole()->bitacoras()->sole())
        ->estado_anterior->toBeNull()
        ->estado_nuevo->toBe('pendiente');
});

test('the log page lists entries newest first', function () {
    $tarea = crearTarea($this->user);

    Carbon::setTestNow('2026-12-03 08:00:00');
    $this->actingAs($this->user)->patch(route('tareas.estado', $tarea), ['estado' => 'en_progreso']);

    Carbon::setTestNow('2026-12-03 09:15:00');
    $this->actingAs($this->user)->post(route('tareas.bitacora.store', $tarea), ['nota' => 'Falta comprar pintura.']);

    $this->actingAs($this->user)
        ->get(route('tareas.bitacora.index', $tarea))
        ->assertOk()
        ->assertSeeInOrder([
            'Nota', 'Ana Torres', '03/12/2026 09:15', 'Falta comprar pintura.',
            'Pendiente', 'En progreso', 'Ana Torres', '03/12/2026 08:00',
        ]);
});

test('the log page escapes notes', function () {
    $tarea = crearTarea($this->user);
    $tarea->bitacoras()->create(['user_id' => $this->user->id, 'nota' => '<script>alert(1)</script>']);

    $this->actingAs($this->user)
        ->get(route('tareas.bitacora.index', $tarea))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

test('deleting a task deletes its log', function () {
    $tarea = crearTarea($this->user);
    $tarea->bitacoras()->create(['user_id' => $this->user->id, 'nota' => 'Revisado.']);

    $this->actingAs($this->user)->delete(route('tareas.destroy', $tarea));

    expect(TareaBitacora::count())->toBe(0);
});
