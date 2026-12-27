<?php

namespace App\Actions\Moderation;

use App\Enums\IdeaState;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RejectIdea
{
    public function __construct(private readonly LogModeration $log) {}

    /** Trả bài chờ duyệt về nháp để tác giả sửa rồi gửi lại; Fork chưa được tính vào cây. */
    public function __invoke(Idea $idea, User $actor, string $reason): Idea
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new DomainException('Nhập lý do trả bài (ít nhất 5 ký tự).');
        }

        if ($idea->state !== IdeaState::Pending) {
            throw new DomainException('Chỉ trả lại được bài đang chờ duyệt.');
        }

        DB::transaction(function () use ($idea, $actor, $reason) {
            $updated = DB::table('ideas')
                ->where('id', $idea->id)
                ->where('state', IdeaState::Pending->value)
                ->update([
                    'state' => IdeaState::Draft->value,
                    'published_at' => null,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                throw new DomainException('Bài không còn ở trạng thái chờ duyệt.');
            }

            DB::table('idea_forks')
                ->where('child_idea_id', $idea->id)
                ->update(['change_summary' => null]);

            ($this->log)($actor, 'idea.reject', 'idea', $idea->id, $reason);
        });

        return $idea->refresh();
    }
}
