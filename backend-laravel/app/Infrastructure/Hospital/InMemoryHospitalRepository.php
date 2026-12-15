<?php

namespace App\Infrastructure\Hospital;

use App\Domain\Hospital\Repositories\HospitalRepositoryInterface;
use App\Domain\Hospital\ValueObjects\UbicacionGPS;

final class InMemoryHospitalRepository implements HospitalRepositoryInterface
{
    public function obtenerTodos(): array
    {
        return [
            [
                'name' => 'Hospital Clínico Viedma',
                'address' => 'Calle Venezuela esq. Germán Urquidi Nº 725, Cochabamba',
                'phone' => '4220229',
                'type' => 'Hospital General · Dermatología',
                'location' => new UbicacionGPS(-17.38563, -66.14846),
            ],
            [
                'name' => 'Hospital Univalle',
                'address' => 'Circuito Bolivia, Calle Acacias esq. Amboró, Cochabamba',
                'phone' => '4272525',
                'type' => 'Hospital · Dermatología',
                'location' => new UbicacionGPS(-17.42143, -66.13286),
            ],
            [
                'name' => 'Clínica Los Olivos',
                'address' => 'Av. Melchor Pérez de Holguín Nº 175, Cochabamba',
                'phone' => '4408801',
                'type' => 'Clínica · Dermatología',
                'location' => new UbicacionGPS(-17.38957, -66.17973),
            ],
            [
                'name' => 'Clínica Copacabana',
                'address' => 'Av. Potosí Nº 1253, Cochabamba',
                'phone' => '4242322',
                'type' => 'Clínica · Consulta Externa',
                'location' => new UbicacionGPS(-17.37320, -66.15540),
            ],
            [
                'name' => 'Clínica Los Ángeles',
                'address' => 'Av. Juan de la Rosa esq. Calle Julio Méndez, Cochabamba',
                'phone' => '4485000',
                'type' => 'Clínica · Dermatología',
                'location' => new UbicacionGPS(-17.37856, -66.16471),
            ],
            [
                'name' => 'Hospital Belga',
                'address' => 'Calle Antezana Nº 455, Cochabamba',
                'phone' => '4229400',
                'type' => 'Hospital · Dermatología',
                'location' => new UbicacionGPS(-17.38764, -66.15347),
            ],
        ];
    }
}
