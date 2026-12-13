<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IaConsulta extends Model
{
    protected $table = 'ia_consultas';

    protected $fillable = [
        'empresa_id', 'user_id', 'pregunta', 'titulo', 'report_key', 'sql_texto',
        'resultado', 'grafico', 'favorito', 'veces', 'ultimo_uso',
    ];

    protected function casts(): array
    {
        return ['resultado' => 'array', 'grafico' => 'array', 'favorito' => 'boolean', 'ultimo_uso' => 'datetime'];
    }
}
