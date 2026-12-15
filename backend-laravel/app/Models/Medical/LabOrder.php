<?php

namespace App\Models\Medical;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabOrder extends Model
{
    protected $table = 'ordenes_laboratorio';

    protected $fillable = [
        'consulta_id', 'medico_id', 'tipo', 'estado', 'indicacion_clinica', 'emitida_at',
    ];

    protected function casts(): array
    {
        return ['emitida_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabOrderItem::class, 'orden_id');
    }
}
