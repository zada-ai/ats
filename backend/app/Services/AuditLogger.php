<?php

namespace App\Services;

use App\Models\AuditEvent;

class AuditLogger
{
    public static function log(
        string $actorName,
        string $actorRole,
        string $action,
        string $entityType,
        string $entityId,
        ?string $oldState = null,
        ?string $newState = null,
        ?string $reason = null
    ): AuditEvent {
        return AuditEvent::create([
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_state' => $oldState,
            'new_state' => $newState,
            'reason' => $reason,
            'ip_address' => request()?->ip() ?? '127.0.0.1',
        ]);
    }
}
