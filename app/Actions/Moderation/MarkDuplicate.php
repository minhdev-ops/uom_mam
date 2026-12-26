<?php

namespace App\Actions\Moderation;

use App\Models\Idea;
use App\Models\User;

class MarkDuplicate
{
    public function __construct(private readonly LogModeration $log) {}

    public function __invoke(Idea $idea, User $actor, Idea $original, ?string $reason = null): Idea
    {
        if ($idea->id === $original->id) {
            throw new \App\Exceptions\DomainException('Không thể gắn bài với chính nó.');
        }

        $idea->update(['duplicate_of_id' => $original->id]);
        ($this->log)($actor, 'idea.mark_duplicate', 'idea', $idea->id, $reason);

        return $idea->refresh();
    }
}
