<?php

namespace App\Models\Medical;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    public const STATES = [
        'Pendiente', 'EnTriaje', 'EsperandoDoctor', 'EnConsulta', 'Finalizada', 'Cancelada', 'NoAsistio',
    ];

    protected $table = 'citas';

    protected $fillable = [
        'paciente_id', 'medico_id', 'horario_medico_id', 'especialidad',
        'inicio_at', 'fin_at', 'estado', 'check_in_at', 'motivo_consulta', 'creada_por',
    ];

    protected function casts(): array
    {
        return ['inicio_at' => 'datetime', 'fin_at' => 'datetime', 'check_in_at' => 'datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'paciente_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'medico_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(DoctorSchedule::class, 'horario_medico_id');
    }

    public function triage(): HasOne
    {
        return $this->hasOne(Triage::class, 'cita_id');
    }

    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class, 'cita_id');
    }

    public function stateHistory(): HasMany
    {
        return $this->hasMany(AppointmentStateHistory::class, 'cita_id');
    }
}
