<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function view(?User $user, Comment $comment): bool
    {
        return $comment->hidden_at === null || ($user?->isStaff() ?? false);
    }

    public function create(User $user): bool
    {
        return $user->canWrite();
    }

    public function update(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id
            && $comment->hidden_at === null
            && $comment->deleted_at === null
            && $user->canWrite();
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id && $comment->hidden_at === null && $user->canWrite();
    }

    /** BR-2.8: chủ bài đánh dấu lỗ hổng "Đã xử lý". */
    public function resolve(User $user, Comment $comment): bool
    {
        return $user->id === $comment->idea?->author_id;
    }

    public function moderate(User $user): bool
    {
        return $user->isStaff() && ! $user->isBanned();
    }
}
