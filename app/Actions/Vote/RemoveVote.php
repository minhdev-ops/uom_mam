<?php

namespace App\Actions\Vote;

use App\Enums\VoteCriterion;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RemoveVote
{
    /**
     * @return array{removed: bool, count: int}
     */
    public function __invoke(Idea $idea, User $user, VoteCriterion $criterion): array
    {
        return DB::transaction(function () use ($idea, $user, $criterion) {
            $removed = DB::table('votes')
                ->where('idea_id', $idea->id)
                ->where('user_id', $user->id)
                ->where('criterion', $criterion->value)
                ->delete();

            if ($removed === 1) {
                DB::table('ideas')
                    ->where('id', $idea->id)
                    ->where($criterion->counterColumn(), '>', 0)
                    ->decrement($criterion->counterColumn());
            }

            $count = (int) DB::table('votes')
                ->where('idea_id', $idea->id)
                ->where('criterion', $criterion->value)
                ->count();

            return ['removed' => $removed === 1, 'count' => $count];
        });
    }
}
