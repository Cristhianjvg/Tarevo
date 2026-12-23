<?php

use App\Modules\Configuracion\Models\Rol;
use App\Modules\Configuracion\Models\User;
use App\Modules\Personal\Models\Personal;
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
    $conUsuario = User::factory()->state(['personal_id' => Personal::factory()->state(['nombre' => 'Ana Torres'])])->create();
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

    $usuario = User::where('personal_id', $fabian->id)->sole();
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

test('user writes require a supervisor before validating the payload', function () {
    $usuario = User::factory()->encargadoOperativo()->create();

    $this->actingAs($usuario)->postJson(route('usuarios.store'), [])->assertForbidden();
    $this->putJson(route('usuarios.update', $usuario), [])->assertForbidden();
});

test('editing a user can replace their roles while keeping their person and password', function () {
    $this->seed(RolesSeeder::class);
    $usuario = User::factory()->encargadoOperativo()->create();
    $rol = Rol::firstWhere('slug', 'supervisor');

    $this->actingAs(User::factory()->supervisor()->create())
        ->put(route('usuarios.update', $usuario), [
            'personal_id' => Personal::factory()->create()->id,
            'username' => 'nuevo-usuario',
            'email' => $usuario->email,
            'roles' => [$rol->id],
        ])->assertRedirect(route('usuarios.index'))
        ->assertSessionHas('success', 'Usuario actualizado exitosamente.');

    $actualizado = $usuario->fresh();
    expect($actualizado->username)->toBe('nuevo-usuario')
        ->and($actualizado->personal_id)->toBe($usuario->personal_id)
        ->and($actualizado->password)->toBe($usuario->password)
        ->and($actualizado->roles->modelKeys())->toBe([$rol->id]);
});

test('a user who created a task cannot be deleted', function () {
    $usuario = User::factory()->create();
    crearTarea($usuario);

    $this->actingAs(User::factory()->supervisor()->create())
        ->delete(route('usuarios.destroy', $usuario))
        ->assertRedirect(route('usuarios.index'))
        ->assertSessionHas('error', 'No se puede eliminar: el usuario creó tareas o rutinas.');

    $this->assertModelExists($usuario);
});

test('a user is not saved if attaching the roles fails', function () {
    $supervisor = User::factory()->supervisor()->create();
    $rol = $supervisor->roles()->sole();
    $personal = Personal::factory()->create();

    $this->actingAs($supervisor)
        ->post(route('usuarios.store'), [
            'personal_id' => $personal->id,
            'username' => 'nuevo-usuario',
            'email' => 'nuevo@tarevo.test',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
            'roles' => [$rol->id, $rol->id],
        ])->assertInternalServerError();

    $this->assertDatabaseMissing('users', ['personal_id' => $personal->id]);
});

test('the public personal directory preserves user name ordering across pages', function () {
    $supervisor = User::factory()->supervisor()->create([
        'personal_id' => Personal::factory()->create(['nombre' => 'Zzz Supervisor'])->id,
    ]);
    for ($numero = 16; $numero >= 1; $numero--) {
        User::factory()->create([
            'personal_id' => Personal::factory()->create(['nombre' => sprintf('Persona %02d', $numero)])->id,
        ]);
    }

    $this->actingAs($supervisor)->get(route('usuarios.index'))
        ->assertOk()
        ->assertSeeInOrder(['Persona 01', 'Persona 15'])
        ->assertDontSee('Persona 16');
    $this->get(route('usuarios.index', ['page' => 2]))
        ->assertOk()
        ->assertSeeInOrder(['Persona 16', 'Zzz Supervisor'])
        ->assertDontSee('Persona 15');
});

test('supervisor password reset revokes established sessions and remember tokens', function () {
    $usuario = User::factory()->encargadoOperativo()->create();
    $supervisor = User::factory()->supervisor()->create();
    $tokenAnterior = $usuario->remember_token;
    $hashAnterior = $usuario->password;

    $this->actingAs($supervisor)->put(route('usuarios.update', $usuario), [
        'username' => $usuario->username,
        'email' => $usuario->email,
        'roles' => $usuario->roles()->pluck('roles.id')->all(),
        'password' => 'nueva-clave-segura',
        'password_confirmation' => 'nueva-clave-segura',
    ])->assertSessionHasNoErrors();

    expect($usuario->fresh()->remember_token)->not->toBe($tokenAnterior);
    expect(Hash::check('nueva-clave-segura', $usuario->fresh()->password))->toBeTrue();

    $this->actingAs($usuario->fresh())->withSession(['password_hash_web' => $hashAnterior])
        ->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});
