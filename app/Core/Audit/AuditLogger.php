<?php

namespace App\Core\Audit;

use App\Core\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public function __construct(
        private readonly ?Request $request = null,
    ) {}

    /**
     * Record an immutable audit log entry.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $action,
        ?Model $auditable = null,
        array $metadata = [],
        ?User $actor = null,
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $request = $this->request ?? (app()->bound('request') ? request() : null);

        return AuditLog::query()->create([
            'actor_id' => $resolvedActor instanceof User ? $resolvedActor->getKey() : null,
            'action' => $action,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'metadata' => $metadata,
        ]);
    }
}
