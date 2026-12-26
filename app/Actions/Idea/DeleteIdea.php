<?php

namespace App\Actions\Idea;

use App\Enums\IdeaState;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Models\User;

class DeleteIdea
{
    /** BR-1.8: xoá mềm; bài có Fork để lại trang thay thế, cây vẫn nguyên. */
    public function __invoke(Idea $idea, User $user): void
    {
        if ($idea->author_id !== $user->id) {
            throw new DomainException('Chỉ chủ bài mới được xoá.');
        }

        $hasPublishedFork = $idea->children()->whereNotNull('published_at')->exists();

        $idea->update([
            'state' => IdeaState::Deleted,
            'deleted_at' => now(),
            'comments_locked' => true,
        ]);

        if ($hasPublishedFork) {
            $idea->forceFill(['state' => IdeaState::Deleted])->save();
        }
    }
}
