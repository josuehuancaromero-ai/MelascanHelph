<?php

namespace App\Models\Medical;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prescription extends Model
{
    protected $table = 'recetas';

    protected $fillable = ['consulta_id', 'prescriptor_id', 'estado', 'indicaciones', 'emitida_at'];

    protected function casts(): array
    {
        return ['emitida_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class, 'receta_id');
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class, 'consulta_id');
    }
}
