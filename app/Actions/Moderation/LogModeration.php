<?php

namespace App\Actions\Moderation;

use App\Models\ModerationLog;
use App\Models\User;

class LogModeration
{
    public function __invoke(?User $actor, string $action, string $targetType, int $targetId, ?string $reason = null): ModerationLog
    {
        return ModerationLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'reason' => $reason,
        ]);
    }
}
