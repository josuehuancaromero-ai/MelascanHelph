<?php

namespace App\Application\UseCases;

use App\Domain\Hospital\Repositories\HospitalRepositoryInterface;
use App\Domain\Hospital\ValueObjects\UbicacionGPS;

final class AsignarHospitalCercanoUseCase
{
    public function __construct(private readonly HospitalRepositoryInterface $hospitales)
    {
    }

    public function ejecutar(float $latitud, float $longitud, float $radioKm = 25): array
    {
        $origen = new UbicacionGPS($latitud, $longitud);
        $resultados = [];

        foreach ($this->hospitales->obtenerTodos() as $hospital) {
            $ubicacion = $hospital['location'];
            $distancia = $origen->distanciaEnKilometros($ubicacion);

            if ($distancia > $radioKm) {
                continue;
            }

            $resultados[] = [
                'nombre' => $hospital['name'],
                'direccion' => $hospital['address'],
                'telefono' => $hospital['phone'],
                'tipo' => $hospital['type'],
                'latitud' => $ubicacion->latitud(),
                'longitud' => $ubicacion->longitud(),
                'distancia_km' => round($distancia, 1),
            ];
        }

        usort($resultados, fn (array $a, array $b): int => $a['distancia_km'] <=> $b['distancia_km']);

        return $resultados;
    }
}
