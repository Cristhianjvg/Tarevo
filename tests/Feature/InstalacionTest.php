<?php

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Rutina;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('an authenticated user can list facilities in name order', function () {
    Instalacion::factory()->create(['nombre' => 'Velódromo']);
    Instalacion::factory()->create(['nombre' => 'Cancha']);

    $this->actingAs($this->user)->get(route('instalaciones.index'))
        ->assertOk()
        ->assertSeeInOrder(['Cancha', 'Velódromo']);
});

test('an authenticated user can create and update a facility', function () {
    $this->actingAs($this->user)
        ->post(route('instalaciones.store'), ['nombre' => 'Cancha', 'user_id' => $this->user->id])
        ->assertRedirect(route('instalaciones.index'))
        ->assertSessionHas('success', 'Instalación creada exitosamente.');

    $instalacion = Instalacion::where('nombre', 'Cancha')->sole();
    $responsable = User::factory()->create();

    $this->put(route('instalaciones.update', $instalacion), [
        'nombre' => 'Cancha cubierta',
        'user_id' => $responsable->id,
        'descripcion' => 'Cancha principal',
        'direccion' => 'Av. del Deporte',
    ])->assertRedirect(route('instalaciones.index'))
        ->assertSessionHas('success', 'Instalación actualizada exitosamente.');

    $this->assertDatabaseHas('instalaciones', [
        'id' => $instalacion->id,
        'nombre' => 'Cancha cubierta',
        'user_id' => $responsable->id,
        'descripcion' => 'Cancha principal',
        'direccion' => 'Av. del Deporte',
    ]);
});

test('creating or updating a facility requires a name and an existing responsible user', function () {
    $instalacion = Instalacion::factory()->create();
    $invalidos = ['user_id' => User::max('id') + 1];

    $this->actingAs($this->user)->from(route('instalaciones.index'))
        ->post(route('instalaciones.store'), $invalidos)
        ->assertRedirect(route('instalaciones.index'))
        ->assertSessionHasErrors(['nombre', 'user_id']);

    $this->from(route('instalaciones.index'))
        ->put(route('instalaciones.update', $instalacion), $invalidos)
        ->assertRedirect(route('instalaciones.index'))
        ->assertSessionHasErrors(['nombre', 'user_id']);

    $this->assertDatabaseCount('instalaciones', 1);
    expect($instalacion->fresh()->nombre)->toBe($instalacion->nombre);
});

test('a facility without dependencies can be deleted', function () {
    $instalacion = Instalacion::factory()->create();

    $this->actingAs($this->user)->delete(route('instalaciones.destroy', $instalacion))
        ->assertRedirect(route('instalaciones.index'))
        ->assertSessionHas('success', 'Instalación eliminada exitosamente.');

    $this->assertModelMissing($instalacion);
});

test('a facility with a routine cannot be deleted', function () {
    $instalacion = Instalacion::factory()->create();
    Rutina::factory()->create(['instalacion_id' => $instalacion->id]);

    $this->actingAs($this->user)->delete(route('instalaciones.destroy', $instalacion))
        ->assertRedirect(route('instalaciones.index'))
        ->assertSessionHas('error', 'No se puede eliminar: la instalación tiene tareas o rutinas asociadas.');

    $this->assertModelExists($instalacion);
});
