<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HabitacionImagen extends Model
{
    protected $table = 'habitacion_imagenes';

    protected $fillable = [
        'habitacion_id', 'ruta', 'orden', 'es_principal', 'alt_text',
    ];

    protected $casts = [
        'es_principal' => 'boolean',
    ];

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }
}
