<?php

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Rutina;
use App\Modules\Personal\Models\Personal;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('users without a management role cannot manage the staff', function () {
    $persona = Personal::factory()->create();
    $sinRol = User::factory()->create();

    $this->actingAs($sinRol)->get(route('personal.index'))->assertForbidden();
    $this->actingAs($sinRol)->post(route('personal.store'), ['nombre' => 'Klever Jiménez'])->assertForbidden();
    $this->actingAs($sinRol)->delete(route('personal.destroy', $persona))->assertForbidden();

    expect(Personal::count())->toBe(2);
});

test('an operations manager can manage the staff', function () {
    $this->actingAs(User::factory()->encargadoOperativo()->create())
        ->get(route('personal.index'))
        ->assertOk();

    $this->post(route('personal.store'), ['nombre' => 'Klever Jiménez'])
        ->assertRedirect(route('personal.index'));

    expect(Personal::where('nombre', 'Klever Jiménez')->exists())->toBeTrue();
});

test('the staff page shows who has a user and who does not', function () {
    Personal::factory()->create(['nombre' => 'Klever Jiménez', 'cargo' => 'Auxiliar de Mantenimiento']);
    $supervisor = User::factory()->supervisor()->create(['username' => 'fabian']);

    $this->actingAs($supervisor)
        ->get(route('personal.index'))
        ->assertOk()
        ->assertSee('Klever Jiménez')
        ->assertSee('Auxiliar de Mantenimiento')
        ->assertSee('Sin usuario')
        ->assertSee('fabian');
});

test('a supervisor can add a person without a user', function () {
    $this->actingAs(User::factory()->supervisor()->create())
        ->post(route('personal.store'), [
            'nombre' => 'Klever Jiménez',
            'cargo' => 'Auxiliar de Mantenimiento',
            'telefono' => '0991234567',
            'activo' => '1',
        ])
        ->assertRedirect(route('personal.index'))
        ->assertSessionHas('success', 'Persona agregada al personal.');

    $persona = Personal::firstWhere('nombre', 'Klever Jiménez');
    expect($persona)
        ->cargo->toBe('Auxiliar de Mantenimiento')
        ->telefono->toBe('0991234567')
        ->activo->toBeTrue()
        ->and(User::where('personal_id', $persona->id)->exists())->toBeFalse();
});

test('a person needs a name', function () {
    $this->actingAs(User::factory()->supervisor()->create())
        ->post(route('personal.store'), ['nombre' => ''])
        ->assertSessionHasErrors('nombre');

    expect(Personal::count())->toBe(1);
});

test('a supervisor can deactivate a person', function () {
    $persona = Personal::factory()->create();

    $this->actingAs(User::factory()->supervisor()->create())
        ->put(route('personal.update', $persona), ['nombre' => $persona->nombre])
        ->assertRedirect(route('personal.index'));

    expect($persona->fresh()->activo)->toBeFalse();
});

test('a supervisor cannot deactivate themselves', function () {
    $supervisor = User::factory()->supervisor()->create();

    $this->actingAs($supervisor)
        ->put(route('personal.update', $supervisor->personal_id), ['nombre' => $supervisor->nombre])
        ->assertSessionHasErrors(['activo' => 'No puedes desactivarte a ti mismo.']);

    expect(Personal::findOrFail($supervisor->personal_id)->activo)->toBeTrue();
});

test('a person without a user can be deleted', function () {
    $persona = Personal::factory()->create();

    $this->actingAs(User::factory()->supervisor()->create())
        ->delete(route('personal.destroy', $persona))
        ->assertRedirect(route('personal.index'))
        ->assertSessionHas('success', 'Persona eliminada exitosamente.');

    expect(Personal::find($persona->id))->toBeNull();
});

test('a person with a user cannot be deleted', function () {
    $usuario = User::factory()->create();

    $this->actingAs(User::factory()->supervisor()->create())
        ->delete(route('personal.destroy', $usuario->personal_id))
        ->assertSessionHas('error', 'No se puede eliminar: la persona tiene un usuario. Elimina primero su usuario.');

    expect(Personal::find($usuario->personal_id))->not->toBeNull();
});

test('a person with routines cannot be deleted', function () {
    $rutina = Rutina::factory()->create();

    $this->actingAs(User::factory()->supervisor()->create())
        ->delete(route('personal.destroy', $rutina->asignada_a_personal_id))
        ->assertSessionHas('error', 'No se puede eliminar: la persona tiene rutinas asignadas. Puedes desactivarla.');

    expect(Personal::find($rutina->asignada_a_personal_id))->not->toBeNull();
});
