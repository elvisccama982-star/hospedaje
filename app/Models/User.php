<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'empresa_id', 'name', 'email', 'telefono', 'rol', 'activo', 'password', 'email_verified_at',
        'last_login_at', 'last_seen_at', 'two_factor_secret',
        'two_factor_recovery_codes', 'two_factor_confirmed_at',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected ?array $permisosCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function invitationsSent()
    {
        return $this->hasMany(UserInvitation::class, 'invited_by');
    }

    public function permissionOverrides()
    {
        return $this->hasMany(UserPermissionOverride::class);
    }

    public function plan()
    {
        return $this->empresa?->plan;
    }

    /** Permisos concedidos al rol del usuario (admin = todos). */
    public function permisos(): array
    {
        if ($this->esAdmin()) {
            return ['*'];
        }
        if ($this->permisosCache === null) {
            $rolePermissions = PermisoRol::where('empresa_id', $this->empresa_id)
                ->where('rol', $this->rol)
                ->pluck('permiso')->all();

            $overrides = $this->relationLoaded('permissionOverrides')
                ? $this->permissionOverrides
                : $this->permissionOverrides()->get();

            foreach ($overrides as $override) {
                if ($override->allowed && ! in_array($override->permiso, $rolePermissions, true)) {
                    $rolePermissions[] = $override->permiso;
                }
                if (! $override->allowed) {
                    $rolePermissions = array_values(array_diff($rolePermissions, [$override->permiso]));
                }
            }

            $this->permisosCache = $rolePermissions;
        }
        return $this->permisosCache;
    }

    /** ¿El usuario tiene un permiso? El admin siempre puede. */
    public function puede(string $permiso): bool
    {
        return $this->esAdmin() || in_array($permiso, $this->permisos(), true);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return filled($this->two_factor_secret) && filled($this->two_factor_confirmed_at);
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at?->gte(now()->subMinutes(5)) ?? false;
    }
}
