<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestPortalToken extends Model
{
    protected $fillable = ['reserva_id', 'token', 'expires_at'];
    protected $casts = ['expires_at' => 'datetime'];

    public function reserva() { return $this->belongsTo(Reserva::class); }
}
