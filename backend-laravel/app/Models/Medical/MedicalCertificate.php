<?php

namespace App\Models\Medical;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalCertificate extends Model
{
    protected $table = 'certificados_medicos';

    protected $fillable = [
        'consulta_id', 'medico_id', 'tipo', 'desde', 'hasta',
        'observaciones', 'numero', 'emitido_at',
    ];

    protected function casts(): array
    {
        return ['desde' => 'date', 'hasta' => 'date', 'emitido_at' => 'datetime'];
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class, 'consulta_id');
    }
}
