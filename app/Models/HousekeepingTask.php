<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;

class HousekeepingTask extends Model
{
    use BelongsToEmpresa;

    protected $fillable = [
        'empresa_id', 'habitacion_id', 'asignado_a', 'creado_por', 'estado',
        'prioridad', 'notas', 'foto_path', 'iniciada_at', 'completada_at',
    ];

    protected $casts = [
        'iniciada_at' => 'datetime',
        'completada_at' => 'datetime',
    ];

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'asignado_a');
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
