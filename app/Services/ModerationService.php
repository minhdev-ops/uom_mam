<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\Report;
use App\Models\User;
use App\Actions\Moderation\BanUser;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ModerationService
{
    public function __construct(private readonly BanUser $banAction) {}

    /**
     * BR-5.3: 3 báo cáo từ 3 tài khoản trên 7 ngày tuổi → tự ẩn.
     * Moderator khôi phục thì không tự ẩn lại → cờ restored trong moderation_logs.
     */
    public function report(User $reporter, array $data): Report
    {
        $ideaId = isset($data['idea_id']) ? (int) $data['idea_id'] : null;
        $commentId = isset($data['comment_id']) ? (int) $data['comment_id'] : null;
        $showcaseId = isset($data['showcase_id']) ? (int) $data['showcase_id'] : null;

        $targets = array_filter([$ideaId, $commentId, $showcaseId], fn ($id) => $id !== null);
        if (count($targets) !== 1) {
            throw new DomainException('Báo cáo cần đúng một đích: bài viết, bình luận hoặc sản phẩm trưng bày.');
        }

        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            throw new DomainException('Chọn lý do báo cáo.');
        }

        $this->assertTargetVisible($ideaId, $commentId, $showcaseId);
        $this->assertNotOwnContent($reporter, $ideaId, $commentId, $showcaseId);

        try {
            $report = Report::create([
                'reporter_id' => $reporter->id,
                'idea_id' => $ideaId,
                'comment_id' => $commentId,
                'showcase_id' => $showcaseId,
                'reason' => mb_substr($reason, 0, 50),
                'note' => isset($data['note']) ? mb_substr(trim((string) $data['note']), 0, 1000) : null,
                'status' => 'open',
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23505') {
                throw new DomainException('Bạn đã báo cáo nội dung này rồi.');
            }
            throw $e;
        }

        $this->maybeAutoHide($report);

        return $report;
    }

    private function assertNotOwnContent(User $reporter, ?int $ideaId, ?int $commentId, ?int $showcaseId): void
    {
        if ($ideaId !== null && Idea::whereKey($ideaId)->value('author_id') === $reporter->id) {
            throw new DomainException('Bạn không thể báo cáo ý tưởng của chính mình.');
        }

        if ($commentId !== null && Comment::whereKey($commentId)->value('user_id') === $reporter->id) {
            throw new DomainException('Bạn không thể báo cáo bình luận của chính mình.');
        }

        if ($showcaseId !== null && \App\Models\Showcase::whereKey($showcaseId)->value('author_id') === $reporter->id) {
            throw new DomainException('Bạn không thể báo cáo sản phẩm của chính mình.');
        }
    }

    private function assertTargetVisible(?int $ideaId, ?int $commentId, ?int $showcaseId): void
    {
        if ($ideaId !== null) {
            $idea = Idea::find($ideaId);
            if ($idea === null || ! in_array($idea->state, [\App\Enums\IdeaState::Published, \App\Enums\IdeaState::Hidden], true)) {
                throw new DomainException('Không tìm thấy nội dung để báo cáo.');
            }
            return;
        }

        if ($commentId !== null) {
            $comment = Comment::find($commentId);
            if ($comment === null || $comment->hidden_at !== null || $comment->deleted_at !== null) {
                throw new DomainException('Không tìm thấy nội dung để báo cáo.');
            }
            return;
        }

        if ($showcaseId !== null) {
            $showcase = \App\Models\Showcase::find($showcaseId);
            if ($showcase === null || $showcase->state === 'deleted') {
                throw new DomainException('Không tìm thấy nội dung để báo cáo.');
            }
        }
    }

    public function maybeAutoHide(Report $report): void
    {
        if ($report->idea_id === null) {
            return;
        }

        $idea = Idea::find($report->idea_id);
        if ($idea === null || $idea->state !== \App\Enums\IdeaState::Published) {
            return;
        }

        $alreadyRestored = DB::table('moderation_logs')
            ->where('target_type', 'idea')
            ->where('target_id', $idea->id)
            ->where('action', 'idea.restore')
            ->exists();

        if ($alreadyRestored) {
            return;
        }

        $validReporters = Report::query()
            ->where('idea_id', $idea->id)
            ->whereHas('reporter', fn ($q) => $q->where('created_at', '<=', now()->subDays(7))->whereNull('banned_at'))
            ->distinct()
            ->count('reporter_id');

        if ($validReporters >= 3) {
            DB::transaction(function () use ($idea) {
                $idea->update(['state' => \App\Enums\IdeaState::Hidden]);
                DB::table('moderation_logs')->insert([
                    'actor_id' => null,
                    'action' => 'idea.auto_hide',
                    'target_type' => 'idea',
                    'target_id' => $idea->id,
                    'reason' => 'Tự động ẩn sau 3 báo cáo từ tài khoản trên 7 ngày tuổi.',
                    'created_at' => now(),
                ]);
            });
        }
    }

    public function ban(User $target, User $actor, string $reason, bool $purgeVotes = false): User
    {
        return ($this->banAction)($target, $actor, $reason, $purgeVotes);
    }
}
