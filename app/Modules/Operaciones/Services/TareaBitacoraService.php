<?php

namespace App\Modules\Operaciones\Services;

use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Models\TareaBitacora;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class TareaBitacoraService
{
    /** @return array<string, mixed> */
    public function getAll(Tarea $tarea): array
    {
        $tarea->load(['instalacion', 'responsable']);

        return [
            'tarea' => $tarea,
            'bitacoras' => $tarea->bitacoras()
                ->with('usuario.personal:id,nombre')
                ->latest()
                ->latest('id')
                ->get(),
        ];
    }

    public function create(Tarea $tarea, User $usuario, ?string $nota, ?UploadedFile $foto = null): TareaBitacora
    {
        $datos = [
            'user_id' => $usuario->id,
            'nota' => $nota,
        ];

        if ($foto === null) {
            return $tarea->bitacoras()->create($datos);
        }

        $ruta = $foto->store('evidencias-tareas', 'local');

        if ($ruta === false) {
            throw ValidationException::withMessages(['foto' => 'No se pudo guardar la foto. Inténtalo de nuevo.']);
        }

        try {
            return DB::transaction(function () use ($tarea, $datos, $ruta): TareaBitacora {
                $actual = Tarea::query()->lockForUpdate()->findOrFail($tarea->id);

                return $actual->bitacoras()->create([...$datos, 'foto_evidencia' => $ruta]);
            }, 3);
        } catch (Throwable $error) {
            $this->eliminarFotos([$ruta]);

            throw $error;
        }
    }

    /** @param list<string> $rutas */
    public function eliminarFotos(array $rutas): void
    {
        if ($rutas !== [] && ! Storage::disk('local')->delete($rutas)) {
            report(new RuntimeException('No se pudieron eliminar todas las fotos de evidencia.'));
        }
    }

    /**
     * Agrega a la bitácora el paso de la tarea a $estadoNuevo, si cambió.
     */
    public function registrarCambioDeEstado(Tarea $tarea, User $usuario, ?string $estadoAnterior, string $estadoNuevo): void
    {
        if ($estadoAnterior === $estadoNuevo) {
            return;
        }

        $tarea->bitacoras()->create([
            'user_id' => $usuario->id,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
        ]);
    }
}
