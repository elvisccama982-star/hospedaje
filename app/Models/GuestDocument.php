<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestDocument extends Model
{
    protected $fillable = ['reserva_id', 'tipo', 'ruta', 'nombre_original', 'estado'];
    public function reserva() { return $this->belongsTo(Reserva::class); }
}
