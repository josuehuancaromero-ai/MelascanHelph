<?php

namespace App\Models\Medical;

use Illuminate\Database\Eloquent\Model;

class PrescriptionItem extends Model
{
    protected $table = 'receta_items';

    protected $fillable = [
        'medicamento', 'concentracion', 'forma_farmaceutica', 'dosis',
        'via', 'frecuencia', 'duracion', 'cantidad', 'instrucciones',
    ];
}
