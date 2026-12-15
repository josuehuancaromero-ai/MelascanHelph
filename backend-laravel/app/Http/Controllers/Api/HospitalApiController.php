<?php

namespace App\Http\Controllers\Api;

use App\Application\UseCases\AsignarHospitalCercanoUseCase;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class HospitalApiController extends Controller
{
    public function __construct(private readonly AsignarHospitalCercanoUseCase $asignarHospitalCercano)
    {
    }

    public function obtenerCercanos(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radio_km' => ['sometimes', 'numeric', 'min:1', 'max:100'],
        ]);

        return response()->json([
            'status' => 'success',
            'hospitales' => $this->asignarHospitalCercano->ejecutar(
                (float) $datos['lat'],
                (float) $datos['lng'],
                (float) ($datos['radio_km'] ?? 25),
            ),
        ]);
    }
}
