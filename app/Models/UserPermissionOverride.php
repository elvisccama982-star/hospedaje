<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;

class UserPermissionOverride extends Model
{
    use BelongsToEmpresa;

    protected $fillable = ['empresa_id', 'user_id', 'permiso', 'allowed'];

    protected $casts = ['allowed' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
