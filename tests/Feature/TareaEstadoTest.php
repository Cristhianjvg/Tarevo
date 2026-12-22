<?php

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\TareaBitacora;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('guests cannot change a task status', function () {
    $tarea = crearTarea($this->user);

    $this->patch(route('tareas.estado', $tarea), ['estado' => 'en_progreso'])
        ->assertRedirect(route('login'));

    expect($tarea->fresh()->estado)->toBe('pendiente');
});

test('a pending task can be started', function () {
    $tarea = crearTarea($this->user);

    $response = $this->actingAs($this->user)
        ->from(route('tareas.index'))
        ->patch(route('tareas.estado', $tarea), ['estado' => 'en_progreso']);

    $response->assertRedirect(route('tareas.index'));
    $response->assertSessionHas('success', 'Tarea «Limpiar graderías» marcada como en progreso.');
    expect($tarea->fresh())
        ->estado->toBe('en_progreso')
        ->realizada_en->toBeNull();
});

test('completing a task records when it was done', function () {
    Carbon::setTestNow('2026-12-03 10:30:00');
    $tarea = crearTarea($this->user, ['estado' => 'en_progreso']);

    $this->actingAs($this->user)
        ->patch(route('tareas.estado', $tarea), ['estado' => 'completada'])
        ->assertSessionHasNoErrors();

    expect($tarea->fresh())
        ->estado->toBe('completada')
        ->realizada_en->toDateTimeString()->toBe('2026-12-03 10:30:00');
});

test('reopening a completed task clears its completion date', function () {
    $tarea = crearTarea($this->user, ['estado' => 'completada', 'realizada_en' => now()]);

    $this->actingAs($this->user)
        ->patch(route('tareas.estado', $tarea), ['estado' => 'pendiente'])
        ->assertSessionHasNoErrors();

    expect($tarea->fresh())
        ->estado->toBe('pendiente')
        ->realizada_en->toBeNull();
});

test('an invalid status is rejected', function () {
    $tarea = crearTarea($this->user);

    $this->actingAs($this->user)
        ->patch(route('tareas.estado', $tarea), ['estado' => 'archivada'])
        ->assertSessionHasErrors('estado');

    expect($tarea->fresh()->estado)->toBe('pendiente');
});

test('the task list shows the quick action for each status', function (string $estado, string $accion) {
    crearTarea($this->user, ['estado' => $estado, 'programada_para' => today()]);

    $this->actingAs($this->user)
        ->get(route('tareas.index'))
        ->assertOk()
        ->assertSee('title="'.$accion.'"', false);
})->with([
    'pending' => ['pendiente', 'Iniciar'],
    'in progress' => ['en_progreso', 'Completar'],
    'completed' => ['completada', 'Reabrir'],
    'cancelled' => ['cancelada', 'Reabrir'],
]);

test('marking an already completed task as completed preserves its original completion date', function () {
    $tarea = crearTarea($this->user, [
        'estado' => 'completada',
        'realizada_en' => '2026-12-01 09:00:00',
    ]);

    $this->actingAs($this->user)
        ->patch(route('tareas.estado', $tarea), ['estado' => 'completada'])
        ->assertSessionHasNoErrors();

    expect($tarea->fresh()->realizada_en->toDateTimeString())->toBe('2026-12-01 09:00:00');
});

test('editing an already completed task preserves its original completion date', function () {
    $tarea = crearTarea($this->user, [
        'estado' => 'completada',
        'realizada_en' => '2026-12-01 09:00:00',
        'asignada_a_personal_id' => $this->user->personal_id,
    ]);

    $this->actingAs($this->user)
        ->put(route('tareas.update', $tarea), [
            'titulo' => 'Limpiar graderías y pasillos',
            'estado' => 'completada',
            'prioridad' => 'media',
            'instalacion_id' => $tarea->instalacion_id,
            'tipo_tarea_id' => $tarea->tipo_tarea_id,
            'asignada_a_personal_id' => $tarea->asignada_a_personal_id,
        ])->assertRedirect(route('tareas.index'))
        ->assertSessionHasNoErrors();

    expect($tarea->fresh()->realizada_en->toDateTimeString())->toBe('2026-12-01 09:00:00');
});

test('a task write is rolled back if the status log cannot be saved', function (string $accion) {
    $tarea = crearTarea($this->user, ['asignada_a_personal_id' => $this->user->personal_id]);
    $datos = [
        'titulo' => 'Limpiar graderías y pasillos',
        'estado' => 'completada',
        'prioridad' => 'media',
        'instalacion_id' => $tarea->instalacion_id,
        'tipo_tarea_id' => $tarea->tipo_tarea_id,
        'asignada_a_personal_id' => $tarea->asignada_a_personal_id,
    ];

    TareaBitacora::creating(static function (): never {
        throw new RuntimeException('Error al guardar la bitácora.');
    });

    $this->actingAs($this->user);
    $respuesta = match ($accion) {
        'store' => $this->post(route('tareas.store'), $datos),
        'update' => $this->put(route('tareas.update', $tarea), $datos),
        'estado' => $this->patch(route('tareas.estado', $tarea), ['estado' => 'completada']),
    };

    $respuesta->assertInternalServerError();
    $this->assertDatabaseCount('tareas', 1);
    expect($tarea->fresh())
        ->titulo->toBe($tarea->titulo)
        ->estado->toBe('pendiente')
        ->realizada_en->toBeNull();
})->with(['store', 'update', 'estado']);
