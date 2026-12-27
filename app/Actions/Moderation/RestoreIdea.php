<?php

namespace App\Actions\Moderation;

use App\Enums\IdeaState;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Models\IdeaFork;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RestoreIdea
{
    public function __construct(private readonly LogModeration $log) {}

    public function __invoke(Idea $idea, User $actor, string $reason): Idea
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new DomainException('Nhập lý do khôi phục (ít nhất 5 ký tự).');
        }

        if ($idea->state !== IdeaState::Hidden) {
            throw new DomainException('Chỉ khôi phục được bài đang bị ẩn.');
        }

        DB::transaction(function () use ($idea, $actor, $reason) {
            $idea->update(['state' => IdeaState::Published]);
            $fork = IdeaFork::where('child_idea_id', $idea->id)->first();
            if ($fork !== null && $fork->published_at === null) {
                DB::table('idea_forks')->where('child_idea_id', $idea->id)->update(['published_at' => now()]);
            }
            ($this->log)($actor, 'idea.restore', 'idea', $idea->id, $reason);
            $this->recountParentForks($idea);
        });

        return $idea->refresh();
    }

    private function recountParentForks(Idea $idea): void
    {
        $fork = IdeaFork::where('child_idea_id', $idea->id)->first();
        if ($fork !== null) {
            $count = Idea::query()
                ->whereIn('id', IdeaFork::where('parent_idea_id', $fork->parent_idea_id)->pluck('child_idea_id'))
                ->where('state', IdeaState::Published)
                ->count();
            DB::table('ideas')->where('id', $fork->parent_idea_id)->update(['fork_count' => $count]);
        }
    }
}
