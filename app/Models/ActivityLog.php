<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use BelongsToEmpresa;

    protected $fillable = [
        'empresa_id', 'user_id', 'action', 'description', 'subject_type',
        'subject_id', 'ip_address', 'user_agent', 'metadata',
    ];

    protected $casts = ['metadata' => 'array'];

    public function actor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subject()
    {
        return $this->morphTo();
    }
}
