<?php

namespace App\Actions\Comment;

use App\Enums\CommentType;
use App\Exceptions\DomainException;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateComment
{
    public function __invoke(Idea $idea, User $user, array $data): Comment
    {
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $clientToken = $data['client_token'] ?? (string) Str::uuid();

        if ($parentId !== null) {
            $parent = Comment::find($parentId);
            if ($parent === null || $parent->idea_id !== $idea->id || $parent->hidden_at !== null || $parent->deleted_at !== null) {
                throw new DomainException('Bình luận cha không tồn tại ở bài này.');
            }
            $parentId = $parent->parent_id ?? $parent->id;
            $type = null;
        } else {
            $type = $data['type'] ?? null;
            if (! $type instanceof CommentType) {
                $type = CommentType::tryFrom((string) $type);
            }
            if ($type === null) {
                throw new DomainException('Chọn loại bình luận: Góp ý tính năng hoặc Chỉ ra lỗ hổng.');
            }
        }

        try {
            return DB::transaction(function () use ($idea, $user, $parentId, $type, $data, $clientToken) {
                $comment = Comment::create([
                    'idea_id' => $idea->id,
                    'user_id' => $user->id,
                    'parent_id' => $parentId,
                    'type' => $type,
                    'body' => trim($data['body']),
                    'client_token' => $clientToken,
                ]);

                DB::table('ideas')->where('id', $idea->id)->increment('comment_count');

                return $comment;
            });
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                return Comment::where('user_id', $user->id)
                    ->where('client_token', $clientToken)
                    ->firstOrFail();
            }
            throw $e;
        }
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        return ($e->errorInfo[0] ?? null) === '23505';
    }
}
