<?php

namespace App\Models\Medical;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreatmentCheckin extends Model
{
    protected $table = 'treatment_checkins';

    protected $fillable = [
        'consulta_id',
        'patient_user_id',
        'checkin_date',
        'period',
        'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'checkin_date' => 'date',
            'checked_in_at' => 'datetime',
        ];
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class, 'consulta_id');
    }
}
