<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AdminActivityLog;
use Illuminate\Http\Request;

class AdminActivityLogger
{
    public function log(
        ?Admin $admin,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        array $metadata = [],
        ?Request $request = null,
    ): AdminActivityLog {
        return AdminActivityLog::create([
            'admin_id' => $admin?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 512) : null,
            'created_at' => now('UTC'),
        ]);
    }
}
