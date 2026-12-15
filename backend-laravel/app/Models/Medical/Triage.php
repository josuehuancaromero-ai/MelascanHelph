<?php

namespace App\Models\Medical;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Triage extends Model
{
    protected $table = 'triajes';

    protected $fillable = [
        'cita_id', 'enfermero_id', 'modificado_por', 'peso_kg', 'altura_cm', 'temperatura_c',
        'presion_sistolica', 'presion_diastolica', 'frecuencia_cardiaca',
        'frecuencia_respiratoria', 'saturacion_oxigeno', 'dolor_escala',
        'notas', 'iniciado_at', 'finalizado_at',
    ];

    protected function casts(): array
    {
        return ['iniciado_at' => 'datetime', 'finalizado_at' => 'datetime'];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'cita_id');
    }
}
