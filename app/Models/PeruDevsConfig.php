<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;

class PeruDevsConfig extends Model
{
    use BelongsToEmpresa;

    protected $table = 'perudevs_configs';

    protected $fillable = ['empresa_id', 'base_url', 'token', 'timeout', 'habilitado'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'timeout' => 'integer',
            'habilitado' => 'boolean',
        ];
    }
}
