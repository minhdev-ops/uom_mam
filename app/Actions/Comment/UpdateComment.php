<?php

namespace App\Actions\Comment;

use App\Models\Comment;
use App\Models\User;

class UpdateComment
{
    public function __invoke(Comment $comment, User $user, string $body): Comment
    {
        $comment->update([
            'body' => trim($body),
            'edited_at' => now(),
        ]);

        return $comment->refresh();
    }
}
