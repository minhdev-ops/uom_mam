<?php

namespace App\Actions\Moderation;

use App\Enums\IdeaState;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HideIdea
{
    public function __construct(private readonly LogModeration $log) {}

    public function __invoke(Idea $idea, User $actor, string $reason): Idea
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new \App\Exceptions\DomainException('Nhập lý do ẩn bài (ít nhất 5 ký tự).');
        }

        DB::transaction(function () use ($idea, $actor, $reason) {
            $idea->update(['state' => IdeaState::Hidden]);
            DB::table('ideas')->where('id', $idea->id)->update(['updated_at' => now()]);
            ($this->log)($actor, 'idea.hide', 'idea', $idea->id, $reason);
            $this->recountParentForks($idea);
        });

        return $idea->refresh();
    }

    private function recountParentForks(Idea $idea): void
    {
        $fork = \App\Models\IdeaFork::where('child_idea_id', $idea->id)->first();
        if ($fork !== null) {
            $count = Idea::query()
                ->whereIn('id', \App\Models\IdeaFork::where('parent_idea_id', $fork->parent_idea_id)->pluck('child_idea_id'))
                ->where('state', IdeaState::Published)
                ->count();
            DB::table('ideas')->where('id', $fork->parent_idea_id)->update(['fork_count' => $count]);
        }
    }
}
