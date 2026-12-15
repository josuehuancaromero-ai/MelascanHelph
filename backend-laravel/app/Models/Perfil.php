<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Perfil extends Model
{
    // Esto permite que los datos del formulario entren a la base de datos
    protected $fillable = [
        'user_id', 
        'nombre_completo', 
        'edad', 
        'donde_nacio', 
        'ubicacion_actual', 
        'plataforma', 
        'color_cabello',
        'color_piel'
    ];

    // Relación: Un perfil pertenece a un usuario
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}