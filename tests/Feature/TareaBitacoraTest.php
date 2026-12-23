<?php

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Models\TareaBitacora;
use App\Modules\Operaciones\Models\TipoTarea;
use App\Modules\Personal\Models\Personal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()
        ->state(['personal_id' => Personal::factory()->state(['nombre' => 'Ana Torres'])])
        ->create();
});

test('guests cannot see or write a task log', function () {
    $tarea = crearTarea($this->user);

    $this->get(route('tareas.bitacora.index', $tarea))->assertRedirect(route('login'));
    $this->post(route('tareas.bitacora.store', $tarea), ['nota' => 'Hola'])->assertRedirect(route('login'));

    expect(TareaBitacora::count())->toBe(0);
});

test('a note can be added to a task log', function () {
    $tarea = crearTarea($this->user);

    $response = $this->actingAs($this->user)
        ->post(route('tareas.bitacora.store', $tarea), ['nota' => 'Se cambió el breaker del tablero 2.']);

    $response->assertRedirect(route('tareas.bitacora.index', $tarea));
    $response->assertSessionHas('success', 'Nota agregada a la bitácora.');
    expect($tarea->bitacoras()->sole())
        ->user_id->toBe($this->user->id)
        ->nota->toBe('Se cambió el breaker del tablero 2.')
        ->estado_anterior->toBeNull()
        ->estado_nuevo->toBeNull();
});

test('a note is required', function () {
    $tarea = crearTarea($this->user);

    $this->actingAs($this->user)
        ->post(route('tareas.bitacora.store', $tarea), ['nota' => ''])
        ->assertSessionHasErrors(['nota' => 'Escribe la nota que quieres agregar a la bitácora.']);

    expect(TareaBitacora::count())->toBe(0);
});

test('a note cannot exceed 2000 characters', function () {
    $tarea = crearTarea($this->user);

    $this->actingAs($this->user)
        ->post(route('tareas.bitacora.store', $tarea), ['nota' => str_repeat('a', 2001)])
        ->assertSessionHasErrors('nota');

    expect(TareaBitacora::count())->toBe(0);
});

test('the quick status action is recorded in the log', function () {
    $tarea = crearTarea($this->user);

    $this->actingAs($this->user)
        ->patch(route('tareas.estado', $tarea), ['estado' => 'en_progreso']);

    expect($tarea->bitacoras()->sole())
        ->user_id->toBe($this->user->id)
        ->estado_anterior->toBe('pendiente')
        ->estado_nuevo->toBe('en_progreso');
});

test('editing a task records the status only when it changes', function (string $estadoNuevo, int $entradas) {
    $tarea = crearTarea($this->user, ['asignada_a_personal_id' => $this->user->personal_id]);

    $this->actingAs($this->user)
        ->put(route('tareas.update', $tarea), [
            'titulo' => 'Limpiar graderías',
            'instalacion_id' => $tarea->instalacion_id,
            'tipo_tarea_id' => $tarea->tipo_tarea_id,
            'asignada_a_personal_id' => $this->user->personal_id,
            'prioridad' => 'media',
            'estado' => $estadoNuevo,
        ])
        ->assertSessionHasNoErrors();

    expect($tarea->bitacoras()->count())->toBe($entradas);
})->with([
    'status unchanged' => ['pendiente', 0],
    'status changed' => ['completada', 1],
]);

test('creating a task opens its log', function () {
    $instalacion = Instalacion::create(['user_id' => $this->user->id, 'nombre' => 'Coliseo']);

    $this->actingAs($this->user)
        ->post(route('tareas.store'), [
            'titulo' => 'Pintar fachada',
            'instalacion_id' => $instalacion->id,
            'tipo_tarea_id' => TipoTarea::factory()->create()->id,
            'asignada_a_personal_id' => $this->user->personal_id,
            'prioridad' => 'media',
        ])
        ->assertSessionHasNoErrors();

    expect(Tarea::sole()->bitacoras()->sole())
        ->estado_anterior->toBeNull()
        ->estado_nuevo->toBe('pendiente');
});

test('the log page lists entries newest first', function () {
    $tarea = crearTarea($this->user);

    Carbon::setTestNow('2026-12-03 08:00:00');
    $this->actingAs($this->user)->patch(route('tareas.estado', $tarea), ['estado' => 'en_progreso']);

    Carbon::setTestNow('2026-12-03 09:15:00');
    $this->actingAs($this->user)->post(route('tareas.bitacora.store', $tarea), ['nota' => 'Falta comprar pintura.']);

    $this->actingAs($this->user)
        ->get(route('tareas.bitacora.index', $tarea))
        ->assertOk()
        ->assertSeeInOrder([
            'Nota', 'Ana Torres', '03/12/2026 09:15', 'Falta comprar pintura.',
            'Pendiente', 'En progreso', 'Ana Torres', '03/12/2026 08:00',
        ]);
});

test('the log page escapes notes', function () {
    $tarea = crearTarea($this->user);
    $tarea->bitacoras()->create(['user_id' => $this->user->id, 'nota' => '<script>alert(1)</script>']);

    $this->actingAs($this->user)
        ->get(route('tareas.bitacora.index', $tarea))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

test('deleting a task deletes its log', function () {
    $tarea = crearTarea($this->user);
    $tarea->bitacoras()->create(['user_id' => $this->user->id, 'nota' => 'Revisado.']);

    $this->actingAs($this->user)->delete(route('tareas.destroy', $tarea));

    expect(TareaBitacora::count())->toBe(0);
});

test('evidence can be attached with or without a note and only viewed via its own task', function (?string $nota) {
    $disco = Storage::fake('local');
    $tarea = crearTarea($this->user);
    $otraTarea = crearTarea($this->user);
    $foto = UploadedFile::fake()->image('evidencia.jpg');

    $this->actingAs($this->user)
        ->post(route('tareas.bitacora.store', $tarea), ['nota' => $nota, 'foto' => $foto])
        ->assertRedirect(route('tareas.bitacora.index', $tarea))
        ->assertSessionHasNoErrors();

    $entrada = $tarea->bitacoras()->sole();
    $disco->assertExists($entrada->foto_evidencia);
    expect($entrada->nota)->toBe($nota);

    $url = route('tareas.bitacora.foto', [$tarea, $entrada]);

    $this->get(route('tareas.bitacora.index', $tarea))->assertSee($url);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $this->get(route('tareas.bitacora.foto', [$otraTarea, $entrada]))->assertNotFound();

    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
})->with([
    'without a note' => [null],
    'with a note' => ['Se reparó la luminaria.'],
]);

test('invalid evidence files are rejected without adding a log entry', function (string $caso) {
    $disco = Storage::fake('local');
    $tarea = crearTarea($this->user);
    $texto = UploadedFile::fake()->createWithContent('entrada.txt', 'no es una imagen');
    $foto = match ($caso) {
        'invalid' => new UploadedFile(
            $texto->getPathname(),
            'evidencia.jpg',
            'image/jpeg',
            test: true,
        ),
        'too large' => UploadedFile::fake()->image('evidencia.png')->size(5121),
    };

    $this->actingAs($this->user)->post(route('tareas.bitacora.store', $tarea), [
        'nota' => 'Revisado.',
        'foto' => $foto,
    ])->assertSessionHasErrors('foto');

    $this->assertDatabaseCount('tarea_bitacoras', 0);
    expect($disco->allFiles())->toBeEmpty();
})->with(['invalid', 'too large']);

test('an uploaded photo is removed if its log entry cannot be saved', function () {
    $disco = Storage::fake('local');
    $tarea = crearTarea($this->user);

    TareaBitacora::creating(static function (): never {
        throw new RuntimeException('Error al guardar la bitácora.');
    });

    $this->actingAs($this->user)->post(route('tareas.bitacora.store', $tarea), [
        'foto' => UploadedFile::fake()->image('evidencia.jpg'),
    ])->assertInternalServerError();

    $this->assertDatabaseCount('tarea_bitacoras', 0);
    expect($disco->allFiles())->toBeEmpty();
});

test('deleting a task removes its stored evidence', function () {
    $disco = Storage::fake('local');
    $tarea = crearTarea($this->user);

    $this->actingAs($this->user)->post(route('tareas.bitacora.store', $tarea), [
        'foto' => UploadedFile::fake()->image('evidencia.jpg'),
    ])->assertSessionHasNoErrors();

    $ruta = $tarea->bitacoras()->sole()->foto_evidencia;
    $disco->assertExists($ruta);

    $this->delete(route('tareas.destroy', $tarea))->assertRedirect(route('tareas.index'));

    $this->assertModelMissing($tarea);
    $disco->assertMissing($ruta);
});

test('the evidence quota rejects additional photos and removes the rejected file', function () {
    $disco = Storage::fake('local');
    $tarea = crearTarea($this->user);
    foreach (range(1, 19) as $numero) {
        $tarea->bitacoras()->create(['user_id' => $this->user->id, 'foto_evidencia' => 'anterior-'.$numero.'.jpg']);
    }

    $this->actingAs($this->user)->post(route('tareas.bitacora.store', $tarea), [
        'foto' => UploadedFile::fake()->image('permitida.jpg'),
    ])->assertSessionHasNoErrors();
    expect($tarea->bitacoras()->count())->toBe(20);
    $archivos = $disco->allFiles();
    expect($archivos)->toHaveCount(1);

    $this->post(route('tareas.bitacora.store', $tarea), [
        'foto' => UploadedFile::fake()->image('rechazada.jpg'),
    ])->assertSessionHasErrors(['foto' => 'La tarea ya tiene el máximo de 20 fotos de evidencia.']);
    expect($tarea->bitacoras()->count())->toBe(20);
    expect($disco->allFiles())->toBe($archivos);

    $this->post(route('tareas.bitacora.store', $tarea), ['nota' => 'Una nota sigue permitida.'])
        ->assertSessionHasNoErrors();
    expect($tarea->bitacoras()->count())->toBe(21);
});

test('task log writes are throttled for the authenticated user', function () {
    $tarea = crearTarea($this->user);
    $this->actingAs($this->user);
    foreach (range(1, 10) as $numero) {
        $this->postJson(route('tareas.bitacora.store', $tarea), ['nota' => 'Nota '.$numero])->assertRedirect();
    }
    $this->postJson(route('tareas.bitacora.store', $tarea), ['nota' => 'Excedida'])->assertTooManyRequests();
    expect($tarea->bitacoras()->count())->toBe(10);
});
