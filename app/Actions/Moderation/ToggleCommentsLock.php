<?php

namespace App\Actions\Moderation;

use App\Models\Idea;
use App\Models\User;

class ToggleCommentsLock
{
    public function __construct(private readonly LogModeration $log) {}

    public function __invoke(Idea $idea, User $actor, string $reason = 'Khoá bình luận'): Idea
    {
        $idea->update(['comments_locked' => ! $idea->comments_locked]);
        ($this->log)($actor, $idea->comments_locked ? 'idea.lock_comments' : 'idea.unlock_comments', 'idea', $idea->id, $reason);

        return $idea->refresh();
    }
}
