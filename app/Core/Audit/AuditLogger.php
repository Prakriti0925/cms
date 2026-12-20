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
        $request = $this->request ?? (! app()->runningInConsole() && app()->bound('request') ? app('request') : null);

        return AuditLog::query()->create([
            'actor_id' => $resolvedActor instanceof User ? $resolvedActor->getKey() : null,
            'action' => $action,
            'auditable_type' => $auditable !== null ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable !== null ? $auditable->getKey() : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'metadata' => $metadata,
        ]);
    }
}
