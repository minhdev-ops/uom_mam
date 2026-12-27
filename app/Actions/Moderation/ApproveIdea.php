<?php

namespace App\Actions\Moderation;

use App\Enums\IdeaState;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Models\IdeaFork;
use App\Models\User;
use App\Notifications\ForkPublished;
use Illuminate\Support\Facades\DB;

class ApproveIdea
{
    public function __construct(private readonly LogModeration $log) {}

    public function __invoke(Idea $idea, User $actor): Idea
    {
        if ($idea->state !== IdeaState::Pending) {
            throw new DomainException('Chỉ duyệt được bài đang chờ duyệt.');
        }

        $fork = DB::transaction(function () use ($idea, $actor) {
            $fork = IdeaFork::where('child_idea_id', $idea->id)->first();

            DB::table('ideas')->where('id', $idea->id)->update([
                'state' => IdeaState::Published->value,
                'published_at' => now(),
                'updated_at' => now(),
            ]);

            if ($fork !== null && $fork->published_at === null) {
                DB::table('idea_forks')
                    ->where('child_idea_id', $idea->id)
                    ->update(['published_at' => now()]);
                DB::table('ideas')->where('id', $fork->parent_idea_id)->increment('fork_count');
            }

            ($this->log)($actor, 'idea.approve', 'idea', $idea->id, 'Duyệt đăng bài');

            return $fork;
        });

        if ($fork !== null) {
            $parentAuthor = Idea::query()->whereKey($fork->parent_idea_id)->first()?->author;
            if ($parentAuthor !== null
                && $parentAuthor->id !== $idea->author_id
                && $parentAuthor->notify_email
                && config('uom.notify_on_comment')
                && $parentAuthor->email !== null) {
                DB::afterCommit(fn () => $parentAuthor->notify(new ForkPublished($idea, $idea->author)));
            }
        }

        return $idea->refresh();
    }
}
