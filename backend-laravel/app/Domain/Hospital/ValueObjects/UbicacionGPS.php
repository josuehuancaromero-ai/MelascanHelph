<?php

namespace App\Domain\Hospital\ValueObjects;

use InvalidArgumentException;

final class UbicacionGPS
{
    private const RADIO_TIERRA_KM = 6371.0088;

    public function __construct(
        private readonly float $latitud,
        private readonly float $longitud,
    ) {
        if ($latitud < -90 || $latitud > 90) {
            throw new InvalidArgumentException('La latitud debe estar entre -90 y 90.');
        }

        if ($longitud < -180 || $longitud > 180) {
            throw new InvalidArgumentException('La longitud debe estar entre -180 y 180.');
        }
    }

    public function latitud(): float
    {
        return $this->latitud;
    }

    public function longitud(): float
    {
        return $this->longitud;
    }

    public function distanciaEnKilometros(UbicacionGPS $destino): float
    {
        $latitudDelta = deg2rad($destino->latitud - $this->latitud);
        $longitudDelta = deg2rad($destino->longitud - $this->longitud);
        $latitudOrigen = deg2rad($this->latitud);
        $latitudDestino = deg2rad($destino->latitud);

        $a = sin($latitudDelta / 2) ** 2
            + cos($latitudOrigen) * cos($latitudDestino) * sin($longitudDelta / 2) ** 2;

        return self::RADIO_TIERRA_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
