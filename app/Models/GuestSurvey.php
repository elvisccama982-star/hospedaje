<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestSurvey extends Model
{
    protected $fillable = ['reserva_id', 'calificacion', 'comentario'];
    public function reserva() { return $this->belongsTo(Reserva::class); }
}
