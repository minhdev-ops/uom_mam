<?php

namespace App\Policies;

use App\Enums\IdeaState;
use App\Models\Idea;
use App\Models\User;

class IdeaPolicy
{
    public function viewAny(?User $user = null): bool
    {
        return true;
    }

    public function view(?User $user, Idea $idea): bool
    {
        if ($idea->state === IdeaState::Published) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $user->id === $idea->author_id || $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->canWrite();
    }

    public function update(User $user, Idea $idea): bool
    {
        return $user->id === $idea->author_id && $user->canWrite();
    }

    public function delete(User $user, Idea $idea): bool
    {
        return $user->id === $idea->author_id && $user->canWrite();
    }

    public function publish(User $user, Idea $idea): bool
    {
        return $user->id === $idea->author_id && $user->canWrite() && $idea->state === IdeaState::Draft;
    }

    public function fork(User $user, Idea $idea): bool
    {
        return $idea->state === IdeaState::Published
            && $user->id !== $idea->author_id
            && $user->canWrite();
    }

    public function vote(User $user, Idea $idea): bool
    {
        return $idea->state === IdeaState::Published
            && $user->id !== $idea->author_id
            && $user->canWrite();
    }

    public function comment(User $user, Idea $idea): bool
    {
        return $idea->state === IdeaState::Published
            && ! $idea->comments_locked
            && $user->canWrite();
    }

    /** BR-A2: Moderator/Admin chỉ ẩn hoặc khôi phục, không sửa nội dung. */
    public function moderate(User $user): bool
    {
        return $user->isStaff() && ! $user->isBanned();
    }

    public function approve(User $user): bool
    {
        return $user->isStaff() && ! $user->isBanned();
    }

    public function markDuplicate(User $user): bool
    {
        return $user->isStaff() && ! $user->isBanned();
    }

    public function lockComments(User $user): bool
    {
        return $user->isStaff() && ! $user->isBanned();
    }
}
