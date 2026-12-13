<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;

class Habitacion extends Model
{
    use BelongsToEmpresa;

    protected $table = 'habitaciones';

    protected $fillable = [
        'empresa_id', 'numero', 'tipo_habitacion_id', 'piso', 'precio_noche',
        'capacidad', 'estado', 'descripcion', 'foto_path', 'amenidades',
    ];

    protected $casts = [
        'precio_noche' => 'decimal:2',
        'amenidades' => 'array',
    ];

    public const ESTADOS = ['disponible', 'ocupada', 'mantenimiento', 'limpieza'];

    public function tipo()
    {
        return $this->belongsTo(TipoHabitacion::class, 'tipo_habitacion_id');
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class);
    }

    public function imagenes()
    {
        return $this->hasMany(HabitacionImagen::class)->orderBy('orden')->orderBy('id');
    }

    public function tareasHousekeeping()
    {
        return $this->hasMany(HousekeepingTask::class);
    }

    public function ultimaTareaHousekeeping()
    {
        return $this->hasOne(HousekeepingTask::class)->latestOfMany();
    }

    public function badgeColor(): string
    {
        return match ($this->estado) {
            'disponible'    => 'success',
            'ocupada'       => 'danger',
            'mantenimiento' => 'warning',
            'limpieza'      => 'info',
            default         => 'secondary',
        };
    }
}
