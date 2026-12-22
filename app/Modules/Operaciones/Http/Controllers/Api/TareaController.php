<?php

namespace App\Modules\Operaciones\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Operaciones\Http\Requests\ListarTareasRequest;
use App\Modules\Operaciones\Http\Resources\TareaResource;
use App\Modules\Operaciones\Services\TareaService;
use Illuminate\Http\JsonResponse;

class TareaController extends Controller
{
    public function __construct(private TareaService $tareas) {}

    public function index(ListarTareasRequest $request): JsonResponse
    {
        $fecha = $request->boolean('sin_fecha') ? null : ($request->date('fecha', '!Y-m-d') ?? today());

        return TareaResource::collection($this->tareas->listar($fecha, $request->user()->personal_id))
            ->response()->header('Cache-Control', 'private, no-store');
    }
}
