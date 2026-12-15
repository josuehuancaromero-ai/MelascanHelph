<?php

namespace App\Models\Medical;

use Illuminate\Database\Eloquent\Model;

class AppointmentStateHistory extends Model
{
    public $timestamps = false;

    protected $table = 'historial_estados_cita';

    protected $fillable = ['cita_id', 'estado_anterior', 'estado_nuevo', 'actor_id', 'ocurrido_at', 'nota'];

    protected function casts(): array
    {
        return ['ocurrido_at' => 'datetime'];
    }
}
