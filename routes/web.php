<?php

use App\Modules\Configuracion\Http\Controllers\Api\SesionController;
use App\Modules\Configuracion\Http\Controllers\LoginController;
use App\Modules\Configuracion\Http\Controllers\UsuarioController;
use App\Modules\Operaciones\Http\Controllers\InstalacionController;
use App\Modules\Operaciones\Http\Controllers\RutinaController;
use App\Modules\Operaciones\Http\Controllers\TareaBitacoraController;
use App\Modules\Operaciones\Http\Controllers\TareaController;
use App\Modules\Operaciones\Http\Controllers\TipoTareaController;
use App\Modules\Personal\Http\Controllers\PersonalController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/', [LoginController::class, 'show'])->middleware('guest')->name('login');

Route::post('/login', [LoginController::class, 'authenticate'])->middleware(['guest', 'throttle:30,1'])->name('login.authenticate');

Route::post('/logout', [LoginController::class, 'logout'])->middleware(['auth', 'auth.session'])->name('logout');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'auth.session'])->name('dashboard');

Route::get('/personal', [PersonalController::class, 'index'])->middleware(['auth', 'auth.session'])->name('personal.index');
Route::post('/personal', [PersonalController::class, 'store'])->middleware(['auth', 'auth.session'])->name('personal.store');
Route::put('/personal/{personal}', [PersonalController::class, 'update'])->middleware(['auth', 'auth.session'])->name('personal.update');
Route::delete('/personal/{personal}', [PersonalController::class, 'destroy'])->middleware(['auth', 'auth.session'])->name('personal.destroy');

Route::get('/usuarios', [UsuarioController::class, 'index'])->middleware(['auth', 'auth.session'])->name('usuarios.index');
Route::post('/usuarios', [UsuarioController::class, 'store'])->middleware(['auth', 'auth.session'])->name('usuarios.store');
Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->middleware(['auth', 'auth.session'])->name('usuarios.update');
Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])->middleware(['auth', 'auth.session'])->name('usuarios.destroy');

Route::get('/instalaciones', [InstalacionController::class, 'index'])->middleware(['auth', 'auth.session'])->name('instalaciones.index');
Route::post('/instalaciones', [InstalacionController::class, 'store'])->middleware(['auth', 'auth.session'])->name('instalaciones.store');
Route::put('/instalaciones/{instalacion}', [InstalacionController::class, 'update'])->middleware(['auth', 'auth.session'])->name('instalaciones.update');
Route::delete('/instalaciones/{instalacion}', [InstalacionController::class, 'destroy'])->middleware(['auth', 'auth.session'])->name('instalaciones.destroy');

Route::get('/tipos-tarea', [TipoTareaController::class, 'index'])->middleware(['auth', 'auth.session'])->name('tipos-tarea.index');
Route::post('/tipos-tarea', [TipoTareaController::class, 'store'])->middleware(['auth', 'auth.session'])->name('tipos-tarea.store');
Route::put('/tipos-tarea/{tipoTarea}', [TipoTareaController::class, 'update'])->middleware(['auth', 'auth.session'])->name('tipos-tarea.update');
Route::delete('/tipos-tarea/{tipoTarea}', [TipoTareaController::class, 'destroy'])->middleware(['auth', 'auth.session'])->name('tipos-tarea.destroy');

Route::get('/rutinas', [RutinaController::class, 'index'])->middleware(['auth', 'auth.session'])->name('rutinas.index');
Route::post('/rutinas', [RutinaController::class, 'store'])->middleware(['auth', 'auth.session'])->name('rutinas.store');
Route::put('/rutinas/{rutina}', [RutinaController::class, 'update'])->middleware(['auth', 'auth.session'])->name('rutinas.update');
Route::delete('/rutinas/{rutina}', [RutinaController::class, 'destroy'])->middleware(['auth', 'auth.session'])->name('rutinas.destroy');
Route::post('/rutinas/{rutina}/tarea', [RutinaController::class, 'crearTarea'])->middleware(['auth', 'auth.session'])->name('rutinas.tareas.store');

Route::get('/tarea', [TareaController::class, 'index'])->middleware(['auth', 'auth.session'])->name('tareas.index');
Route::post('/tarea', [TareaController::class, 'store'])->middleware(['auth', 'auth.session'])->name('tareas.store');
Route::put('/tarea/{tarea}', [TareaController::class, 'update'])->middleware(['auth', 'auth.session'])->name('tareas.update');
Route::patch('/tarea/{tarea}/estado', [TareaController::class, 'cambiarEstado'])->middleware(['auth', 'auth.session'])->name('tareas.estado');
Route::delete('/tarea/{tarea}', [TareaController::class, 'destroy'])->middleware(['auth', 'auth.session'])->name('tareas.destroy');
Route::get('/tarea/{tarea}/bitacora', [TareaBitacoraController::class, 'index'])->middleware(['auth', 'auth.session'])->name('tareas.bitacora.index');
Route::post('/tarea/{tarea}/bitacora', [TareaBitacoraController::class, 'store'])->middleware(['auth', 'auth.session'])->middleware('throttle:10,1')->name('tareas.bitacora.store');
Route::get('/tarea/{tarea}/bitacora/{bitacora}/foto', [TareaBitacoraController::class, 'foto'])
    ->middleware(['auth', 'auth.session'])->scopeBindings()->name('tareas.bitacora.foto');

Route::prefix('api/v1')->name('api.v1.')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/sesion', [SesionController::class, 'show'])->name('sesion.show');
    Route::post('/sesion', [SesionController::class, 'store'])->name('sesion.store');
    Route::delete('/sesion', [SesionController::class, 'destroy'])->middleware(['auth', 'auth.session'])->name('sesion.destroy');
    Route::get('/tareas', [App\Modules\Operaciones\Http\Controllers\Api\TareaController::class, 'index'])->middleware(['auth', 'auth.session'])->name('tareas.index');
    Route::get('/tareas/{tarea}', [App\Modules\Operaciones\Http\Controllers\Api\TareaController::class, 'show'])->middleware(['auth', 'auth.session'])->whereNumber('tarea')->name('tareas.show');
});

Route::get('/api/docs', function (): View {
    abort_unless(app()->environment(['local', 'testing']), 404);

    return view('docs.index');
})->name('api.docs');

Route::get('/api/docs/openapi.json', function (): JsonResponse {
    abort_unless(app()->environment(['local', 'testing']), 404);

    return response()->json(json_decode(file_get_contents(resource_path('openapi/tarevo.json')), true, flags: JSON_THROW_ON_ERROR));
})->name('api.docs.spec');
