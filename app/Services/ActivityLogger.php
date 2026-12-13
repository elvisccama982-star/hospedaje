<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    public static function record(
        string $action,
        string $description,
        ?Model $subject = null,
        array $metadata = [],
        ?User $actor = null,
        ?int $empresaId = null,
    ): ActivityLog {
        $actor ??= auth()->user();
        $request = request();

        return ActivityLog::withoutGlobalScopes()->create([
            'empresa_id' => $empresaId ?? $actor?->empresa_id ?? data_get($subject, 'empresa_id'),
            'user_id' => $actor?->id,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'ip_address' => $request?->ip(),
            'user_agent' => str($request?->userAgent())->limit(500)->toString(),
            'metadata' => $metadata ?: null,
        ]);
    }
}
