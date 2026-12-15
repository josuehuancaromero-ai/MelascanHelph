<?php

namespace App\Models\Medical;

use Illuminate\Database\Eloquent\Model;

class LabOrderItem extends Model
{
    protected $table = 'orden_items';

    protected $fillable = ['codigo', 'nombre', 'indicaciones'];
}
