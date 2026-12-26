<?php

namespace App\Actions\Vote;

use App\Enums\VoteCriterion;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddVote
{
    /**
     * BR-2.3/2.4: idempotent — chỉ tăng bộ đếm khi thật sự chèn dòng mới.
     *
     * @return array{added: bool, count: int}
     */
    public function __invoke(Idea $idea, User $user, VoteCriterion $criterion): array
    {
        return DB::transaction(function () use ($idea, $user, $criterion) {
            $added = DB::table('votes')->insertOrIgnore([
                'idea_id' => $idea->id,
                'user_id' => $user->id,
                'criterion' => $criterion->value,
                'content_version' => $idea->content_version,
                'created_at' => now(),
            ]);

            if ($added === 1) {
                DB::table('ideas')->where('id', $idea->id)->increment($criterion->counterColumn());
            }

            $count = (int) DB::table('votes')
                ->where('idea_id', $idea->id)
                ->where('criterion', $criterion->value)
                ->count();

            return ['added' => $added === 1, 'count' => $count];
        });
    }
}
