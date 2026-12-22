<?php

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Models\TipoTarea;
use App\Modules\Personal\Models\Personal;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;

uses(LazilyRefreshDatabase::class);

/**
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function datosDeTarea(array $cambios = []): array
{
    return [
        'titulo' => 'Barrido de pasillos',
        'instalacion_id' => Instalacion::factory()->create()->id,
        'tipo_tarea_id' => TipoTarea::factory()->create()->id,
        'asignada_a_personal_id' => Personal::factory()->create()->id,
        'prioridad' => 'alta',
        'duracion_minutos' => 60,
        ...$cambios,
    ];
}

test('a task can be assigned to a person without a user', function () {
    $klever = Personal::factory()->create(['nombre' => 'Klever Jiménez']);

    $this->actingAs(User::factory()->create())
        ->post(route('tareas.store'), datosDeTarea(['asignada_a_personal_id' => $klever->id]))
        ->assertRedirect(route('tareas.index'))
        ->assertSessionHasNoErrors();

    expect(Tarea::sole())
        ->asignada_a_personal_id->toBe($klever->id)
        ->prioridad->toBe('alta')
        ->duracion_minutos->toBe(60);
});

test('a task cannot be assigned to an inactive person', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('tareas.store'), datosDeTarea([
            'asignada_a_personal_id' => Personal::factory()->inactivo()->create()->id,
        ]))
        ->assertSessionHasErrors(['asignada_a_personal_id' => 'Selecciona una persona activa del personal.']);

    expect(Tarea::count())->toBe(0);
});

test('a task needs a valid priority', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('tareas.store'), datosDeTarea(['prioridad' => 'urgente']))
        ->assertSessionHasErrors('prioridad');

    expect(Tarea::count())->toBe(0);
});

test('the task list shows the responsible person and the priority', function () {
    $usuario = User::factory()->create();
    crearTarea($usuario, [
        'asignada_a_personal_id' => Personal::factory()->create(['nombre' => 'Klever Jiménez'])->id,
        'prioridad' => 'alta',
        'duracion_minutos' => 45,
        'programada_para' => today(),
    ]);

    $this->actingAs($usuario)
        ->get(route('tareas.index'))
        ->assertOk()
        ->assertSee('Klever Jiménez')
        ->assertSee('Alta')
        ->assertSee('45 min');
});

test('the task list keeps quotes and markup intact in the data used to edit or duplicate', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('tareas.store'), datosDeTarea([
            'descripcion' => 'Revisar la puerta "norte" <b>hoy</b>',
            'programada_para' => today()->toDateString(),
        ]));

    $this->get(route('tareas.index'))
        ->assertSee('data-descripcion="Revisar la puerta &quot;norte&quot; &lt;b&gt;hoy&lt;/b&gt;"', false);
});

test('the task list defaults to today and can show another scheduled date', function () {
    $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));
    $usuario = User::factory()->create();

    crearTarea($usuario, ['titulo' => 'Tarea de medianoche', 'programada_para' => '2026-12-08 00:00:00']);
    crearTarea($usuario, ['titulo' => 'Tarea de la noche', 'programada_para' => '2026-12-08 23:59:59']);
    crearTarea($usuario, ['titulo' => 'Tarea de mañana', 'programada_para' => '2026-12-09 00:00:00']);
    crearTarea($usuario, ['titulo' => 'Tarea pendiente de programar']);

    $this->actingAs($usuario)->get(route('tareas.index'))
        ->assertOk()
        ->assertSee('value="2026-12-08"', false)
        ->assertSeeInOrder(['Tarea de medianoche', 'Tarea de la noche'])
        ->assertDontSee('Tarea de mañana')
        ->assertDontSee('Tarea pendiente de programar');

    $this->get(route('tareas.index', ['fecha' => '2026-12-09']))
        ->assertOk()
        ->assertSee('value="2026-12-09"', false)
        ->assertSee('Tarea de mañana')
        ->assertDontSee('Tarea de medianoche');

    $this->get(route('tareas.index', ['sin_fecha' => 1]))
        ->assertOk()
        ->assertSee('Tarea pendiente de programar')
        ->assertDontSee('Tarea de mañana');
});

test('the selected date stays in task pagination links', function () {
    $usuario = User::factory()->create();

    for ($numero = 1; $numero <= 16; $numero++) {
        crearTarea($usuario, [
            'titulo' => sprintf('Mantenimiento %02d', $numero),
            'programada_para' => '2026-12-10 08:00:00',
        ]);
    }

    $this->actingAs($usuario)->get(route('tareas.index', ['fecha' => '2026-12-10']))
        ->assertSee('fecha=2026-12-10&amp;page=2', false)
        ->assertDontSee('Mantenimiento 16');

    $this->get(route('tareas.index', ['fecha' => '2026-12-10', 'page' => 2]))
        ->assertSee('Mantenimiento 16')
        ->assertDontSee('Mantenimiento 01');
});

test('the task list rejects an invalid date', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('tareas.index', ['fecha' => '2026-02-30']))
        ->assertRedirect(route('tareas.index'))
        ->assertSessionHasErrors(['fecha' => 'Selecciona una fecha válida.']);
});

test('task creation keeps its author and initial state outside client input', function (?string $fecha) {
    $autor = User::factory()->create();
    $otroUsuario = User::factory()->create();

    $this->actingAs($autor)->post(route('tareas.store'), datosDeTarea([
        'programada_para' => $fecha,
        'duracion_minutos' => null,
        'creada_por_user_id' => $otroUsuario->id,
        'estado' => 'completada',
        'realizada_en' => '2026-12-10 12:00:00',
    ]))->assertRedirect(route('tareas.index'))->assertSessionHasNoErrors();

    $tarea = Tarea::sole();
    expect($tarea)
        ->creada_por_user_id->toBe($autor->id)
        ->estado->toBe('pendiente')
        ->realizada_en->toBeNull()
        ->duracion_minutos->toBeNull();
    expect($tarea->programada_para?->format('Y-m-d H:i:s'))->toBe($fecha);
    expect($tarea->bitacoras()->sole())
        ->user_id->toBe($autor->id)
        ->estado_anterior->toBeNull()
        ->estado_nuevo->toBe('pendiente');
})->with([null, '2026-12-10 08:30:00']);
