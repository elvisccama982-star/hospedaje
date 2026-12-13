<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IaConfig extends Model
{
    protected $table = 'ia_configs';

    protected $fillable = ['empresa_id', 'provider', 'base_url', 'model', 'api_key', 'image_api_key', 'use_resumen'];

    protected $hidden = ['api_key', 'image_api_key'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted', 'image_api_key' => 'encrypted', 'use_resumen' => 'boolean'];
    }
}
