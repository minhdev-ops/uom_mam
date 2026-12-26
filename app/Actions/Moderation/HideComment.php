<?php

namespace App\Actions\Moderation;

use App\Exceptions\DomainException;
use App\Models\Comment;
use App\Models\User;

class HideComment
{
    public function __construct(private readonly LogModeration $log) {}

    public function __invoke(Comment $comment, User $actor, string $reason): Comment
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new DomainException('Nhập lý do ẩn bình luận (ít nhất 5 ký tự).');
        }

        $comment->update(['hidden_at' => now()]);
        ($this->log)($actor, 'comment.hide', 'comment', $comment->id, $reason);

        return $comment->refresh();
    }
}
