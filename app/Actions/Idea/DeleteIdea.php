<?php

namespace App\Actions\Idea;

use App\Enums\IdeaState;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Models\User;

class DeleteIdea
{
    /** BR-1.8: xoá mềm; bài có Fork để lại trang thay thế, cây vẫn nguyên. */
    public function __invoke(Idea $idea, User $user): void
    {
        if ($idea->author_id !== $user->id) {
            throw new DomainException('Chỉ chủ bài mới được xoá.');
        }

        $fork = \App\Models\IdeaFork::where('child_idea_id', $idea->id)->first();

        $idea->update([
            'state' => IdeaState::Deleted,
            'deleted_at' => now(),
            'comments_locked' => true,
        ]);

        if ($fork !== null && $fork->published_at !== null) {
            $count = Idea::query()
                ->whereIn('id', \App\Models\IdeaFork::where('parent_idea_id', $fork->parent_idea_id)->whereNotNull('published_at')->pluck('child_idea_id'))
                ->where('state', IdeaState::Published)
                ->count();
            \Illuminate\Support\Facades\DB::table('ideas')->where('id', $fork->parent_idea_id)->update(['fork_count' => $count]);
        }
    }
}
