<?php

use App\Models\Instalacion;
use App\Models\Personal;
use App\Models\Tarea;
use App\Models\TipoTarea;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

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
        ->post(route('tareas.store'), datosDeTarea(['descripcion' => 'Revisar la puerta "norte" <b>hoy</b>']));

    $this->get(route('tareas.index'))
        ->assertSee('data-descripcion="Revisar la puerta &quot;norte&quot; &lt;b&gt;hoy&lt;/b&gt;"', false);
});
