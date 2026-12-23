<?php

use App\Modules\Configuracion\Http\Requests\LoginRequest;
use App\Modules\Configuracion\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the login page is shown to guests', function () {
    $this->get(route('login'))->assertOk();
});

test('users can log in with valid credentials', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.authenticate'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('the session id is regenerated after logging in', function () {
    $user = User::factory()->create();

    $this->startSession();
    $sessionIdBeforeLogin = session()->getId();

    $this->post(route('login.authenticate'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    expect(session()->getId())->not->toBe($sessionIdBeforeLogin);
});

test('users cannot log in with a wrong password', function () {
    $user = User::factory()->create();

    $response = $this->from(route('login'))->post(route('login.authenticate'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);
    $this->assertGuest();
});

test('the login form requires a valid email and a password', function () {
    $response = $this->post(route('login.authenticate'), [
        'email' => 'not-an-email',
        'password' => '',
    ]);

    $response->assertSessionHasErrors(['email', 'password']);
    $this->assertGuest();
});

test('login is blocked after too many failed attempts', function () {
    $user = User::factory()->create();

    foreach (range(1, LoginRequest::MAX_INTENTOS) as $attempt) {
        $this->post(route('login.authenticate'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    $response = $this->post(route('login.authenticate'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Demasiados intentos fallidos');
    $this->assertGuest();
});

test('remember me sets the remember token', function () {
    $user = User::factory()->create(['remember_token' => null]);

    $this->post(route('login.authenticate'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => '1',
    ]);

    expect($user->fresh()->remember_token)->not->toBeNull();
});

test('authenticated users are redirected away from the login page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('login'))->assertRedirect(route('dashboard'));
});

test('guests are redirected to the login page from protected pages', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('users can log out', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

test('account lockout applies across different client addresses and expires', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    foreach (range(1, 20) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$attempt])
            ->post(route('login.authenticate'), ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors('email');
    }

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.100'])
        ->post(route('login.authenticate'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->travel(61)->seconds();
    $this->post(route('login.authenticate'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('login requests across different accounts are throttled by address', function () {
    foreach (range(1, 30) as $attempt) {
        $this->postJson(route('login.authenticate'), ['email' => 'persona'.$attempt.'@example.test', 'password' => 'incorrecta'])
            ->assertUnprocessable();
    }

    $this->postJson(route('login.authenticate'), ['email' => 'otra@example.test', 'password' => 'incorrecta'])
        ->assertTooManyRequests();
});
