<?php

namespace App\Models\Medical;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Consultation extends Model
{
    protected $table = 'consultas';

    protected $fillable = [
        'cita_id', 'medico_id', 'triaje_id', 'motivo', 'historia_enfermedad',
        'evaluacion', 'diagnostico_cie10', 'diagnostico_texto',
        'diagnostico_secundario_cie10', 'diagnostico_secundario_texto', 'plan',
        'seguimiento', 'iniciada_at', 'finalizada_at', 'treatment_name',
        'treatment_instructions', 'treatment_starts_on', 'treatment_ends_on',
        'routine_am', 'routine_pm', 'follow_up_on',
    ];

    protected function casts(): array
    {
        return [
            'iniciada_at' => 'datetime',
            'finalizada_at' => 'datetime',
            'treatment_starts_on' => 'date',
            'treatment_ends_on' => 'date',
            'routine_am' => 'boolean',
            'routine_pm' => 'boolean',
            'follow_up_on' => 'date',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'cita_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'consulta_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(LabOrder::class, 'consulta_id');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(MedicalCertificate::class, 'consulta_id');
    }

    public function treatmentCheckins(): HasMany
    {
        return $this->hasMany(TreatmentCheckin::class, 'consulta_id');
    }
}
