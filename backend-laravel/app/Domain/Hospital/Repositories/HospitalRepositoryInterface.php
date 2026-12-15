<?php

namespace App\Domain\Hospital\Repositories;

use App\Domain\Hospital\ValueObjects\UbicacionGPS;

interface HospitalRepositoryInterface
{
    /** @return array<int, array{name: string, address: string, phone: string, type: string, location: UbicacionGPS}> */
    public function obtenerTodos(): array;
}
