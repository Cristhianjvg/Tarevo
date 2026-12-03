<?php

use App\Models\Instalacion;
use App\Models\Tarea;
use App\Models\TipoTarea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

/**
 * @param  array<string, mixed>  $atributos
 */
function crearTarea(User $user, array $atributos = []): Tarea
{
    $instalacion = Instalacion::create(['user_id' => $user->id, 'nombre' => 'Coliseo']);

    return Tarea::create([
        'creada_por_user_id' => $user->id,
        'instalacion_id' => $instalacion->id,
        'tipo_tarea_id' => TipoTarea::factory()->create()->id,
        'titulo' => 'Limpiar graderías',
        ...$atributos,
    ]);
}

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
    crearTarea($this->user, ['estado' => $estado]);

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
