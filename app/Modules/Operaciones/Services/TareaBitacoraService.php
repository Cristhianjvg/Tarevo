<?php

namespace App\Modules\Operaciones\Services;

use App\Modules\Configuracion\PublicApi\UsuariosApi;
use App\Modules\Operaciones\Models\Tarea;
use App\Modules\Operaciones\Models\TareaBitacora;
use App\Modules\Personal\PublicApi\PersonalApi;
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
        $tarea->load('instalacion');
        $tarea->setRelation('responsable', $tarea->asignada_a_personal_id === null ? null : PersonalApi::buscar($tarea->asignada_a_personal_id));
        $bitacoras = $tarea->bitacoras()->latest()->latest('id')->get();
        $usuarios = UsuariosApi::porIds($bitacoras->pluck('user_id')->unique()->values()->all());
        $bitacoras->each(fn ($entrada) => $entrada->setRelation('usuario', $usuarios[$entrada->user_id] ?? null));

        return [
            'tarea' => $tarea,
            'bitacoras' => $bitacoras,
        ];
    }

    public function create(Tarea $tarea, int $usuarioId, ?string $nota, ?UploadedFile $foto = null): TareaBitacora
    {
        $datos = [
            'user_id' => $usuarioId,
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

                if ($actual->bitacoras()->whereNotNull('foto_evidencia')->count() >= 20) {
                    throw ValidationException::withMessages(['foto' => 'La tarea ya tiene el máximo de 20 fotos de evidencia.']);
                }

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
    public function registrarCambioDeEstado(Tarea $tarea, int $usuarioId, ?string $estadoAnterior, string $estadoNuevo): void
    {
        if ($estadoAnterior === $estadoNuevo) {
            return;
        }

        $tarea->bitacoras()->create([
            'user_id' => $usuarioId,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
        ]);
    }
}
