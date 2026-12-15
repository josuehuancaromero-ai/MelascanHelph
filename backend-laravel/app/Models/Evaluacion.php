<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Medical\PatientEvolutionPhoto;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluacion extends Model
{
    /**
     * Nombre real de la tabla en la base de datos
     */
    protected $table = 'evaluaciones';
    // Esto permite que Laravel guarde los datos del formulario de golpe
    protected $fillable = [
        'nombre_paciente', 
        'user_id',
        'asimetria', 
        'bordes', 
        'color', 
        'diametro', 
        'evolucion', 
        'sintomas_alarma',
        'antecedentes_familiares',
        'ubicacion_anatomica',
        'puntaje_total', 
        'nivel_riesgo',
        'imagen_facial_path',
        'ia2_status',
        'ia2_resultado',
        'ia2_error',
        'ia2_procesado_en'
    ];

    protected $casts = [
        'ia2_resultado' => 'array',
        'ia2_procesado_en' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function evolutionPhotos(): HasMany
    {
        return $this->hasMany(PatientEvolutionPhoto::class, 'evaluation_id')
            ->orderBy('taken_at')
            ->orderBy('id');
    }
}
