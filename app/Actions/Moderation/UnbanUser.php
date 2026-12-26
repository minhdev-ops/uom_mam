<?php

namespace App\Actions\Moderation;

use App\Models\User;

class UnbanUser
{
    public function __construct(private readonly LogModeration $log) {}

    public function __invoke(User $target, User $actor, string $reason = 'Mở khoá tài khoản'): User
    {
        $target->update(['banned_at' => null]);
        ($this->log)($actor, 'user.unban', 'user', $target->id, $reason);

        return $target->refresh();
    }
}
