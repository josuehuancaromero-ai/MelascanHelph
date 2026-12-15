<?php

namespace App\Models\Medical;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DoctorSchedule extends Model
{
    protected $table = 'horarios_medicos';

    protected $fillable = [
        'medico_id', 'especialidad', 'dia_semana', 'hora_inicio', 'hora_fin',
        'duracion_minutos', 'vigente_desde', 'vigente_hasta', 'sede', 'activo',
    ];

    protected function casts(): array
    {
        return ['vigente_desde' => 'date', 'vigente_hasta' => 'date', 'activo' => 'boolean'];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'medico_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'horario_medico_id');
    }
}
