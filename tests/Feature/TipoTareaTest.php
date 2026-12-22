<?php

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Models\TipoTarea;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('guests cannot access the task types page', function () {
    $this->get(route('tipos-tarea.index'))->assertRedirect(route('login'));
});

test('the task types page lists the task types', function () {
    TipoTarea::factory()->create(['nombre' => 'Limpieza']);
    TipoTarea::factory()->create(['nombre' => 'Mantenimiento']);

    $this->actingAs($this->user)
        ->get(route('tipos-tarea.index'))
        ->assertOk()
        ->assertSeeInOrder(['Limpieza', 'Mantenimiento']);
});

test('a task type can be created', function () {
    $response = $this->actingAs($this->user)->post(route('tipos-tarea.store'), [
        'nombre' => 'Jardinería',
        'descripcion' => 'Cuidado de zonas verdes.',
    ]);

    $response->assertRedirect(route('tipos-tarea.index'));
    $response->assertSessionHas('success', 'Tipo de tarea creado exitosamente.');
    $this->assertDatabaseHas('tipos_tarea', [
        'nombre' => 'Jardinería',
        'descripcion' => 'Cuidado de zonas verdes.',
    ]);
});

test('a task type requires a name', function () {
    $this->actingAs($this->user)
        ->post(route('tipos-tarea.store'), ['nombre' => ''])
        ->assertSessionHasErrors('nombre');

    expect(TipoTarea::count())->toBe(0);
});

test('a task type name must be unique', function () {
    TipoTarea::factory()->create(['nombre' => 'Limpieza']);

    $this->actingAs($this->user)
        ->post(route('tipos-tarea.store'), ['nombre' => 'Limpieza'])
        ->assertSessionHasErrors(['nombre' => 'Ya existe un tipo de tarea con ese nombre.']);

    expect(TipoTarea::count())->toBe(1);
});

test('a task type can be updated', function () {
    $tipoTarea = TipoTarea::factory()->create(['nombre' => 'Limpieza']);

    $response = $this->actingAs($this->user)->put(route('tipos-tarea.update', $tipoTarea), [
        'nombre' => 'Limpieza profunda',
        'descripcion' => 'Limpieza a fondo.',
    ]);

    $response->assertRedirect(route('tipos-tarea.index'));
    $response->assertSessionHas('success', 'Tipo de tarea actualizado exitosamente.');
    expect($tipoTarea->fresh())
        ->nombre->toBe('Limpieza profunda')
        ->descripcion->toBe('Limpieza a fondo.');
});

test('a task type can keep its own name when updated', function () {
    $tipoTarea = TipoTarea::factory()->create(['nombre' => 'Limpieza']);

    $this->actingAs($this->user)
        ->put(route('tipos-tarea.update', $tipoTarea), [
            'nombre' => 'Limpieza',
            'descripcion' => 'Nueva descripción.',
        ])
        ->assertSessionHasNoErrors();

    expect($tipoTarea->fresh()->descripcion)->toBe('Nueva descripción.');
});

test('a task type cannot be renamed to an existing name', function () {
    TipoTarea::factory()->create(['nombre' => 'Limpieza']);
    $tipoTarea = TipoTarea::factory()->create(['nombre' => 'Mantenimiento']);

    $this->actingAs($this->user)
        ->put(route('tipos-tarea.update', $tipoTarea), ['nombre' => 'Limpieza'])
        ->assertSessionHasErrors('nombre');

    expect($tipoTarea->fresh()->nombre)->toBe('Mantenimiento');
});

test('a task type without tasks can be deleted', function () {
    $tipoTarea = TipoTarea::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('tipos-tarea.destroy', $tipoTarea));

    $response->assertRedirect(route('tipos-tarea.index'));
    $response->assertSessionHas('success', 'Tipo de tarea eliminado exitosamente.');
    $this->assertModelMissing($tipoTarea);
});

test('a task type with tasks cannot be deleted', function () {
    $tipoTarea = TipoTarea::factory()->create();
    $instalacion = Instalacion::create(['user_id' => $this->user->id, 'nombre' => 'Coliseo']);

    Tarea::create([
        'creada_por_user_id' => $this->user->id,
        'instalacion_id' => $instalacion->id,
        'tipo_tarea_id' => $tipoTarea->id,
        'titulo' => 'Limpiar graderías',
    ]);

    $response = $this->actingAs($this->user)->delete(route('tipos-tarea.destroy', $tipoTarea));

    $response->assertRedirect(route('tipos-tarea.index'));
    $response->assertSessionHas('error', 'No se puede eliminar: el tipo de tarea tiene tareas o rutinas asociadas.');
    $this->assertModelExists($tipoTarea);
});
