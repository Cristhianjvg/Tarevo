<?php

namespace App\Modules\Configuracion\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Configuracion\Http\Requests\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SesionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'autenticado' => $request->user() !== null,
            'usuario' => $request->user() === null ? null : [
                'id' => $request->user()->id,
                'nombre' => $request->user()->nombre,
                'personal_id' => $request->user()->personal_id,
            ],
            'csrf_token' => $request->session()->token(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(LoginRequest $request): JsonResponse
    {
        if ($request->user() !== null) {
            return response()->json([
                'message' => 'Ya tienes una sesión iniciada. Ciérrala antes de entrar con otra cuenta.',
            ], 409)->header('Cache-Control', 'private, no-store');
        }

        $request->authenticate();
        $request->session()->regenerate();

        return response()->json([
            'data' => ['id' => $request->user()->id, 'nombre' => $request->user()->nombre],
            'csrf_token' => $request->session()->token(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Sesión cerrada.'])
            ->header('Cache-Control', 'private, no-store');
    }
}
