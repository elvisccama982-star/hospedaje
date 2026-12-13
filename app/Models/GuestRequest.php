<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestRequest extends Model
{
    protected $fillable = ['reserva_id', 'tipo', 'detalle', 'estado', 'resuelto_at'];
    protected $casts = ['resuelto_at' => 'datetime'];
    public function reserva() { return $this->belongsTo(Reserva::class); }
}
