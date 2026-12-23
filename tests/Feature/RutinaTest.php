<?php

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Rutina;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Models\TipoTarea;
use App\Modules\Operaciones\Services\RutinaService;
use App\Modules\Personal\Models\Personal;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

/**
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function datosDeRutina(array $cambios = []): array
{
    return [
        'nombre' => 'Limpieza de la sala de Karate Do',
        'descripcion' => 'Limpieza y desinfección integral.',
        'instalacion_id' => Instalacion::factory()->create()->id,
        'tipo_tarea_id' => TipoTarea::factory()->create()->id,
        'asignada_a_personal_id' => Personal::factory()->create()->id,
        'prioridad' => 'alta',
        'duracion_minutos' => 45,
        'frecuencia' => 'diaria',
        'intervalo' => 1,
        'dias_semana' => [0, 1, 2, 3, 4],
        'hora_programada' => '08:00',
        'fecha_inicio' => '2026-12-07',
        'activa' => '1',
        ...$cambios,
    ];
}

test('users without a management role cannot manage routines', function () {
    $rutina = Rutina::factory()->create();
    $sinRol = User::factory()->create();

    $this->actingAs($sinRol)->get(route('rutinas.index'))->assertForbidden();
    $this->actingAs($sinRol)->post(route('rutinas.store'), datosDeRutina())->assertForbidden();
    $this->actingAs($sinRol)->delete(route('rutinas.destroy', $rutina))->assertForbidden();

    expect(Rutina::count())->toBe(1);
});

test('an operations manager can create a routine', function () {
    $encargado = User::factory()->encargadoOperativo()->create();

    $this->actingAs($encargado)->get(route('rutinas.index'))->assertOk();

    $this->post(route('rutinas.store'), datosDeRutina())
        ->assertRedirect(route('rutinas.index'));

    expect(Rutina::sole()->creada_por_user_id)->toBe($encargado->id);
});

test('the routines page lists each routine with when it repeats', function () {
    Rutina::factory()->deLunesAViernes()->create(['nombre' => 'Aseo del tatami', 'hora_programada' => '08:45']);

    $this->actingAs(User::factory()->supervisor()->create())
        ->get(route('rutinas.index'))
        ->assertOk()
        ->assertSee('Aseo del tatami')
        ->assertSee('Lunes a viernes · 08:45');
});

test('a supervisor can create a routine', function () {
    $supervisor = User::factory()->supervisor()->create();
    $datos = datosDeRutina();

    $this->actingAs($supervisor)
        ->post(route('rutinas.store'), $datos)
        ->assertRedirect(route('rutinas.index'))
        ->assertSessionHas('success', 'Rutina creada exitosamente.');

    expect(Rutina::sole())
        ->nombre->toBe('Limpieza de la sala de Karate Do')
        ->creada_por_user_id->toBe($supervisor->id)
        ->asignada_a_personal_id->toBe($datos['asignada_a_personal_id'])
        ->dias_semana->toBe([0, 1, 2, 3, 4])
        ->prioridad->toBe('alta')
        ->duracion_minutos->toBe(45)
        ->activa->toBeTrue();
});

test('a weekly routine needs at least one day', function () {
    $this->actingAs(User::factory()->supervisor()->create())
        ->post(route('rutinas.store'), datosDeRutina(['frecuencia' => 'semanal', 'dias_semana' => []]))
        ->assertSessionHasErrors(['dias_semana' => 'Selecciona al menos un día de la semana.']);

    expect(Rutina::count())->toBe(0);
});

test('a routine cannot be assigned to an inactive person', function () {
    $this->actingAs(User::factory()->supervisor()->create())
        ->post(route('rutinas.store'), datosDeRutina([
            'asignada_a_personal_id' => Personal::factory()->inactivo()->create()->id,
        ]))
        ->assertSessionHasErrors(['asignada_a_personal_id' => 'Selecciona una persona activa del personal.']);

    expect(Rutina::count())->toBe(0);
});

test('two routines in the same facility cannot share a name', function () {
    $existente = Rutina::factory()->create(['nombre' => 'Barrido de pasillos']);

    $this->actingAs(User::factory()->supervisor()->create())
        ->post(route('rutinas.store'), datosDeRutina([
            'nombre' => 'Barrido de pasillos',
            'instalacion_id' => $existente->instalacion_id,
        ]))
        ->assertSessionHasErrors(['nombre' => 'Ya existe una rutina con ese nombre en la instalación.']);

    expect(Rutina::count())->toBe(1);
});

test('a supervisor can deactivate a routine', function () {
    $rutina = Rutina::factory()->create();
    $datos = datosDeRutina(['nombre' => $rutina->nombre]);
    unset($datos['activa']);

    $this->actingAs(User::factory()->supervisor()->create())
        ->put(route('rutinas.update', $rutina), $datos)
        ->assertRedirect(route('rutinas.index'))
        ->assertSessionHasNoErrors();

    expect($rutina->fresh()->activa)->toBeFalse();
});

test('deleting a routine keeps the tasks it already created', function () {
    $rutina = Rutina::factory()->create();
    $tarea = app(RutinaService::class)->generarTareaPara($rutina, today());

    $this->actingAs(User::factory()->supervisor()->create())
        ->delete(route('rutinas.destroy', $rutina))
        ->assertRedirect(route('rutinas.index'));

    expect(Rutina::count())->toBe(0)
        ->and(Tarea::find($tarea->id))->not->toBeNull()
        ->rutina_id->toBeNull();
});

test('a task can be created by hand from an inactive routine on any date', function () {
    $encargado = User::factory()->encargadoOperativo()->create();
    $rutina = Rutina::factory()->create(['activa' => false, 'nombre' => 'Limpieza prepartido', 'prioridad' => 'alta']);

    $this->actingAs($encargado)
        ->post(route('rutinas.tareas.store', $rutina), ['fecha' => '2026-12-12', 'hora' => '09:30'])
        ->assertSessionHasNoErrors();

    expect(Tarea::sole())
        ->rutina_id->toBe($rutina->id)
        ->titulo->toBe('Limpieza prepartido')
        ->prioridad->toBe('alta')
        ->estado->toBe('pendiente')
        ->creada_por_user_id->toBe($encargado->id)
        ->and(Tarea::sole()->programada_para->format('Y-m-d H:i'))->toBe('2026-12-12 09:30');
});

test('a routine does not get a second task on the same day', function () {
    $rutina = Rutina::factory()->create();
    $this->actingAs(User::factory()->encargadoOperativo()->create());

    $this->post(route('rutinas.tareas.store', $rutina), ['fecha' => '2026-12-12']);
    $this->post(route('rutinas.tareas.store', $rutina), ['fecha' => '2026-12-12'])
        ->assertSessionHasErrors(['fecha' => 'Esta rutina ya tiene una tarea para ese día.']);

    expect(Tarea::count())->toBe(1);
});

test('users without a management role cannot create tasks from a routine', function () {
    $rutina = Rutina::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('rutinas.tareas.store', $rutina), ['fecha' => '2026-12-12'])
        ->assertForbidden();

    expect(Tarea::count())->toBe(0);
});

test('routine writes require an operations role before validating the payload', function () {
    $rutina = Rutina::factory()->create();

    $this->actingAs(User::factory()->create())->postJson(route('rutinas.store'), [])->assertForbidden();
    $this->putJson(route('rutinas.update', $rutina), [])->assertForbidden();
    $this->postJson(route('rutinas.tareas.store', $rutina), [])->assertForbidden();
});

test('a task cannot be created by hand when the routine responsible person is inactive', function () {
    $rutina = Rutina::factory()->create([
        'asignada_a_personal_id' => Personal::factory()->inactivo()->create()->id,
    ]);

    $this->actingAs(User::factory()->encargadoOperativo()->create())
        ->from(route('rutinas.index'))
        ->post(route('rutinas.tareas.store', $rutina), ['fecha' => '2026-12-12'])
        ->assertRedirect(route('rutinas.index'))
        ->assertSessionHasErrors([
            'fecha' => 'El responsable de la rutina está inactivo. Edita la rutina y asigna a otra persona.',
        ]);

    $this->assertDatabaseCount('tareas', 0);
});

test('creating a task by hand requires a date and time in the expected formats', function () {
    $rutina = Rutina::factory()->create();

    $this->actingAs(User::factory()->encargadoOperativo()->create())
        ->post(route('rutinas.tareas.store', $rutina), ['fecha' => '12/12/2026', 'hora' => '09:30:00'])
        ->assertSessionHasErrors(['fecha', 'hora']);

    $this->assertDatabaseCount('tareas', 0);
});

test('the routine task modal defaults to today', function () {
    $this->travelTo('2026-12-08 10:00:00');

    $this->actingAs(User::factory()->supervisor()->create())->get(route('rutinas.index'))
        ->assertOk()
        ->assertSee('data-fecha-hoy="2026-12-08"', false)
        ->assertSee('id="tarea_rutina_fecha" name="fecha" type="date" value="2026-12-08"', false);
});

test('the routine task modal preserves the submitted date after validation', function () {
    $this->travelTo('2026-12-08 10:00:00');

    $this->actingAs(User::factory()->supervisor()->create())
        ->withSession(['_old_input' => ['_modal' => 'tarea', 'fecha' => '2026-12-25']])
        ->get(route('rutinas.index'))->assertOk()
        ->assertSee('id="tarea_rutina_fecha" name="fecha" type="date" value="2026-12-25"', false);
});
