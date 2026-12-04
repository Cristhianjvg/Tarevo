<?php

use App\Models\Personal;
use App\Models\Rol;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

test('only supervisors can manage users', function (string $rol) {
    $usuario = $rol === 'encargado_operativo'
        ? User::factory()->encargadoOperativo()->create()
        : User::factory()->create();

    $this->actingAs($usuario)->get(route('usuarios.index'))->assertForbidden();
    $this->actingAs($usuario)->delete(route('usuarios.destroy', User::factory()->create()))->assertForbidden();

    expect(User::count())->toBe(2);
})->with(['sin rol', 'encargado_operativo']);

test('the users page lists the users and offers only staff without a user', function () {
    $conUsuario = User::factory()->for(Personal::factory()->state(['nombre' => 'Ana Torres']))->create();
    Personal::factory()->create(['nombre' => 'Klever Jiménez']);
    Personal::factory()->inactivo()->create(['nombre' => 'Persona Retirada']);

    $this->actingAs(User::factory()->supervisor()->create())
        ->get(route('usuarios.index'))
        ->assertOk()
        ->assertSee($conUsuario->email)
        ->assertSee('<option value="'.Personal::firstWhere('nombre', 'Klever Jiménez')->id.'"', false)
        ->assertDontSee('Persona Retirada')
        ->assertDontSee('<option value="'.$conUsuario->personal_id.'"', false);
});

test('a supervisor can give a person a user with several roles', function () {
    $this->seed(RolesSeeder::class);
    $fabian = Personal::factory()->create(['nombre' => 'Fabian']);
    $roles = Rol::pluck('id')->all();

    $this->actingAs(User::factory()->supervisor()->create())
        ->post(route('usuarios.store'), [
            'personal_id' => $fabian->id,
            'username' => 'fabian',
            'email' => 'fabian@tarevo.test',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
            'roles' => $roles,
        ])
        ->assertRedirect(route('usuarios.index'))
        ->assertSessionHas('success', 'Usuario creado exitosamente.');

    $usuario = $fabian->usuario;
    expect($usuario)
        ->username->toBe('fabian')
        ->nombre->toBe('Fabian')
        ->and(Hash::check('clave-segura', $usuario->password))->toBeTrue()
        ->and($usuario->roles->pluck('slug')->sort()->values()->all())->toBe(['encargado_operativo', 'supervisor']);
});

test('a person can have only one user', function () {
    $existente = User::factory()->create();

    $this->actingAs(User::factory()->supervisor()->create())
        ->post(route('usuarios.store'), [
            'personal_id' => $existente->personal_id,
            'username' => 'otro',
            'email' => 'otro@tarevo.test',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
            'roles' => [Rol::firstWhere('slug', 'supervisor')->id],
        ])
        ->assertSessionHasErrors(['personal_id' => 'Esa persona ya tiene un usuario.']);

    expect(User::count())->toBe(2);
});

test('a user needs at least one role', function () {
    $this->actingAs(User::factory()->supervisor()->create())
        ->post(route('usuarios.store'), [
            'personal_id' => Personal::factory()->create()->id,
            'username' => 'klever',
            'email' => 'klever@tarevo.test',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
        ])
        ->assertSessionHasErrors(['roles' => 'Selecciona al menos un rol.']);

    expect(User::count())->toBe(1);
});

test('a supervisor cannot remove their own supervisor role', function () {
    $this->seed(RolesSeeder::class);
    $supervisor = User::factory()->supervisor()->create();

    $this->actingAs($supervisor)
        ->put(route('usuarios.update', $supervisor), [
            'username' => $supervisor->username,
            'email' => $supervisor->email,
            'roles' => [Rol::firstWhere('slug', 'encargado_operativo')->id],
        ])
        ->assertSessionHasErrors(['roles' => 'No puedes quitarte el rol de supervisor.']);

    expect($supervisor->fresh()->esSupervisor())->toBeTrue();
});

test('deleting a user keeps the person in the staff', function () {
    $usuario = User::factory()->create();

    $this->actingAs(User::factory()->supervisor()->create())
        ->delete(route('usuarios.destroy', $usuario))
        ->assertRedirect(route('usuarios.index'))
        ->assertSessionHas('success', 'Usuario eliminado. La persona sigue en el personal.');

    expect(User::find($usuario->id))->toBeNull()
        ->and(Personal::find($usuario->personal_id))->not->toBeNull();
});

test('a supervisor cannot delete their own user', function () {
    $supervisor = User::factory()->supervisor()->create();

    $this->actingAs($supervisor)
        ->delete(route('usuarios.destroy', $supervisor))
        ->assertSessionHas('error', 'No puedes eliminar tu propio usuario.');

    expect(User::find($supervisor->id))->not->toBeNull();
});
