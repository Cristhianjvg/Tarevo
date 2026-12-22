<?php

use App\Modules\Operaciones\Models\Rutina;
use App\Modules\Operaciones\Models\Tarea;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('it creates the day task from an active routine', function () {
    $rutina = Rutina::factory()->create([
        'nombre' => 'Limpieza de la sala de Boxeo',
        'hora_programada' => '11:00',
        'prioridad' => 'alta',
        'duracion_minutos' => 30,
    ]);

    $this->artisan('tarevo:generar-tareas', ['--fecha' => '2026-12-07'])
        ->expectsOutputToContain('Se crearon 1 tareas para el 07/12/2026.')
        ->assertSuccessful();

    $tarea = Tarea::sole();
    expect($tarea)
        ->rutina_id->toBe($rutina->id)
        ->titulo->toBe('Limpieza de la sala de Boxeo')
        ->descripcion->toBe($rutina->descripcion)
        ->asignada_a_personal_id->toBe($rutina->asignada_a_personal_id)
        ->creada_por_user_id->toBe($rutina->creada_por_user_id)
        ->instalacion_id->toBe($rutina->instalacion_id)
        ->tipo_tarea_id->toBe($rutina->tipo_tarea_id)
        ->programada_para->toDateTimeString()->toBe('2026-12-07 11:00:00')
        ->prioridad->toBe('alta')
        ->duracion_minutos->toBe(30)
        ->estado->toBe('pendiente')
        ->and($tarea->bitacoras()->sole())
        ->estado_anterior->toBeNull()
        ->estado_nuevo->toBe('pendiente');
});

test('running it twice on the same day does not duplicate tasks', function () {
    Rutina::factory()->create();

    $this->artisan('tarevo:generar-tareas', ['--fecha' => '2026-12-07'])->assertSuccessful();
    $this->artisan('tarevo:generar-tareas', ['--fecha' => '2026-12-07'])
        ->expectsOutputToContain('Se crearon 0 tareas')
        ->assertSuccessful();

    expect(Tarea::count())->toBe(1);
});

test('it uses today when no date is given', function () {
    $this->travelTo('2026-12-07 06:00:00');
    Rutina::factory()->create(['hora_programada' => '08:00']);

    $this->artisan('tarevo:generar-tareas')->assertSuccessful();

    expect(Tarea::sole()->programada_para->toDateTimeString())->toBe('2026-12-07 08:00:00');
});

test('a routine without a time is scheduled at the start of the day', function () {
    Rutina::factory()->create(['hora_programada' => null]);

    $this->artisan('tarevo:generar-tareas', ['--fecha' => '2026-12-07'])->assertSuccessful();

    expect(Tarea::sole()->programada_para->toDateTimeString())->toBe('2026-12-07 00:00:00');
});

test('a monday to friday routine only creates tasks on weekdays', function (string $fecha, int $tareas) {
    Rutina::factory()->deLunesAViernes()->create();

    $this->artisan('tarevo:generar-tareas', ['--fecha' => $fecha])->assertSuccessful();

    expect(Tarea::count())->toBe($tareas);
})->with([
    'friday' => ['2026-12-04', 1],
    'saturday' => ['2026-12-05', 0],
    'sunday' => ['2026-12-06', 0],
    'monday' => ['2026-12-07', 1],
]);

test('it skips routines that are inactive or outside their dates', function (array $atributos) {
    Rutina::factory()->create($atributos);

    $this->artisan('tarevo:generar-tareas', ['--fecha' => '2026-12-07'])->assertSuccessful();

    expect(Tarea::count())->toBe(0);
})->with([
    'inactive' => [['activa' => false]],
    'not started yet' => [['fecha_inicio' => '2026-12-08']],
    'already ended' => [['fecha_fin' => '2026-12-06']],
]);

test('a routine every two weeks skips the week in between', function (string $fecha, int $tareas) {
    Rutina::factory()->create([
        'frecuencia' => 'semanal',
        'intervalo' => 2,
        'dias_semana' => [2],
        'fecha_inicio' => '2026-12-02',
    ]);

    $this->artisan('tarevo:generar-tareas', ['--fecha' => $fecha])->assertSuccessful();

    expect(Tarea::count())->toBe($tareas);
})->with([
    'first wednesday' => ['2026-12-02', 1],
    'thursday of the same week' => ['2026-12-03', 0],
    'wednesday of the week in between' => ['2026-12-09', 0],
    'wednesday two weeks later' => ['2026-12-16', 1],
]);

test('a monthly routine on day 31 runs on the last day of shorter months', function (string $fecha, int $tareas) {
    Rutina::factory()->create(['frecuencia' => 'mensual', 'dia_mes' => 31]);

    $this->artisan('tarevo:generar-tareas', ['--fecha' => $fecha])->assertSuccessful();

    expect(Tarea::count())->toBe($tareas);
})->with([
    'last day of february' => ['2027-02-28', 1],
    'day before' => ['2027-02-27', 0],
    'day 31 of a long month' => ['2027-01-31', 1],
]);

test('a yearly routine runs only on its day and month', function (string $fecha, int $tareas) {
    Rutina::factory()->create(['frecuencia' => 'anual', 'dia_mes' => 15, 'mes' => 3]);

    $this->artisan('tarevo:generar-tareas', ['--fecha' => $fecha])->assertSuccessful();

    expect(Tarea::count())->toBe($tareas);
})->with([
    'its day' => ['2027-03-15', 1],
    'same day of another month' => ['2027-04-15', 0],
]);

test('it rejects an invalid date', function (string $fecha) {
    Rutina::factory()->create();

    $this->artisan('tarevo:generar-tareas', ['--fecha' => $fecha])
        ->expectsOutputToContain('La fecha debe ser válida y tener el formato AAAA-MM-DD.')
        ->assertFailed();

    expect(Tarea::count())->toBe(0);
})->with([
    'wrong format' => ['07/12/2026'],
    'day that does not exist' => ['2026-02-30'],
]);
