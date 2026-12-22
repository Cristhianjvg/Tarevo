<?php

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Rutina;
use App\Modules\Personal\Models\Personal;
use Database\Seeders\CronogramaSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Env::getRepository()->set('SEEDER_PASSWORD', 'clave-inicial');
});

afterEach(function () {
    Env::getRepository()->clear('SEEDER_PASSWORD');
});

test('it loads the staff, the only user and the 28 routines of the schedule', function () {
    $this->seed(CronogramaSeeder::class);

    $fabian = User::sole();

    expect(Personal::orderBy('nombre')->pluck('nombre')->all())
        ->toBe(['Carlos Sotomayor', 'Cesar Espinoza', 'Fabian', 'Jhovanny Alverca', 'Klever Jiménez'])
        ->and($fabian->nombre)->toBe('Fabian')
        ->and($fabian->email)->toBe('fabian@tarevo.test')
        ->and(Hash::check('clave-inicial', $fabian->password))->toBeTrue()
        ->and($fabian->roles->pluck('slug')->sort()->values()->all())->toBe(['encargado_operativo', 'supervisor'])
        ->and(Rutina::count())->toBe(28)
        ->and(Rutina::where('activa', false)->count())->toBe(4)
        ->and(Instalacion::count())->toBe(21);
});

test('it splits the routines among the four workers as in the sheet', function () {
    $this->seed(CronogramaSeeder::class);

    $rutinasPorPersona = Rutina::all()
        ->countBy(fn (Rutina $rutina): string => Personal::findOrFail($rutina->asignada_a_personal_id)->nombre)
        ->sortKeys()
        ->all();

    expect($rutinasPorPersona)->toBe([
        'Carlos Sotomayor' => 6,
        'Cesar Espinoza' => 8,
        'Jhovanny Alverca' => 5,
        'Klever Jiménez' => 9,
    ]);
});

test('a weekday routine of the schedule keeps its time, duration and priority', function () {
    $this->seed(CronogramaSeeder::class);

    $rutina = Rutina::firstWhere('nombre', 'Limpieza y desinfección de la sala de Karate Do');

    expect($rutina)
        ->frecuencia->toBe('diaria')
        ->dias_semana->toBe([0, 1, 2, 3, 4])
        ->hora_programada->toStartWith('08:00')
        ->duracion_minutos->toBe(45)
        ->prioridad->toBe('media')
        ->descripcion->toContain('Tramo: Área de entrenamiento');
});

test('running it again does not duplicate anything', function () {
    $this->seed(CronogramaSeeder::class);
    $this->seed(CronogramaSeeder::class);

    expect(Personal::count())->toBe(5)
        ->and(User::count())->toBe(1)
        ->and(Rutina::count())->toBe(28)
        ->and(Instalacion::count())->toBe(21);
});

test('running it again keeps the changes made from the application', function () {
    $this->seed(CronogramaSeeder::class);
    $rutina = Rutina::firstWhere('nombre', 'Limpieza y desinfección de la sala de Boxeo');
    $rutina->update(['hora_programada' => '14:00', 'activa' => false]);

    $this->seed(CronogramaSeeder::class);

    expect($rutina->fresh())
        ->hora_programada->toStartWith('14:00')
        ->activa->toBeFalse();
});

test('it fails without an initial password for the user', function () {
    Env::getRepository()->clear('SEEDER_PASSWORD');

    expect(fn () => $this->seed(CronogramaSeeder::class))
        ->toThrow(RuntimeException::class, 'Define SEEDER_PASSWORD en el entorno');

    expect(User::count())->toBe(0);
});
