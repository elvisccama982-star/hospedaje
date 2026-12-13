<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    use BelongsToEmpresa;

    protected $fillable = ['empresa_id', 'user_id', 'nombre', 'ruta', 'tamano', 'estado'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getTamanoLegibleAttribute(): string
    {
        $bytes = (float) $this->tamano;
        foreach (['B', 'KB', 'MB', 'GB'] as $unidad) {
            if ($bytes < 1024 || $unidad === 'GB') {
                return number_format($bytes, $unidad === 'B' ? 0 : 2).' '.$unidad;
            }
            $bytes /= 1024;
        }

        return '0 B';
    }
}
