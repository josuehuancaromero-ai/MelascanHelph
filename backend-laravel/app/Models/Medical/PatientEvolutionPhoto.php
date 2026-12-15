<?php

namespace App\Models\Medical;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientEvolutionPhoto extends Model
{
    protected $fillable = [
        'patient_id',
        'evaluation_id',
        'uploaded_by',
        'file_path',
        'original_name',
        'taken_at',
        'caption',
    ];

    protected function casts(): array
    {
        return ['taken_at' => 'date'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Evaluacion::class, 'evaluation_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
