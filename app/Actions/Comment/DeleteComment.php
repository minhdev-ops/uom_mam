<?php

namespace App\Actions\Comment;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteComment
{
    /** BR-2.9: xoá bình luận có trả lời thì để lại "Bình luận đã xóa". */
    public function __invoke(Comment $comment, User $user): void
    {
        $hasReplies = Comment::where('parent_id', $comment->id)->exists();

        if ($hasReplies) {
            $comment->update(['deleted_at' => now(), 'body' => '']);
        } else {
            DB::transaction(function () use ($comment) {
                $comment->delete();
                DB::table('ideas')->where('id', $comment->idea_id)
                    ->where('comment_count', '>', 0)
                    ->decrement('comment_count');
            });
        }
    }
}
