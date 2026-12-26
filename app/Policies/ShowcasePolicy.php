<?php

namespace App\Policies;

use App\Models\Showcase;
use App\Models\User;

class ShowcasePolicy
{
    public function view(?User $user, Showcase $showcase): bool
    {
        if ($showcase->state === 'published') {
            return true;
        }

        return $user !== null && ($user->id === $showcase->author_id || $user->isStaff());
    }

    public function create(User $user): bool
    {
        return $user->canWrite();
    }

    public function update(User $user, Showcase $showcase): bool
    {
        return $user->id === $showcase->author_id && $user->canWrite();
    }

    public function delete(User $user, Showcase $showcase): bool
    {
        return $user->id === $showcase->author_id && $user->canWrite();
    }

    public function moderate(User $user): bool
    {
        return $user->isStaff() && ! $user->isBanned();
    }
}
