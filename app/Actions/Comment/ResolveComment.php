<?php

namespace App\Actions\Comment;

use App\Models\Comment;
use App\Models\User;

class ResolveComment
{
    /** BR-2.8: chủ bài đánh dấu lỗ hổng đã xử lý; bình luận vẫn hiển thị. */
    public function __invoke(Comment $comment, User $user): Comment
    {
        $comment->update([
            'resolved_at' => $comment->resolved_at === null ? now() : null,
        ]);

        return $comment->refresh();
    }
}
