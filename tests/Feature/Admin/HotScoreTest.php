<?php

namespace Tests\Feature\Admin;

use App\Models\Idea;
use App\Models\Vote;
use App\Services\HotScoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HotScoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_hot_score_counts_distinct_users_in_72h_and_excludes_author(): void
    {
        $author = \App\Models\User::factory()->create();
        $u1 = \App\Models\User::factory()->create();
        $u2 = \App\Models\User::factory()->create();
        $oldUser = \App\Models\User::factory()->create();

        $idea = Idea::factory()->published()->for($author, 'author')->create();

        foreach ([\App\Enums\VoteCriterion::Need, \App\Enums\VoteCriterion::Feasible] as $c) {
            DB::table('votes')->insert([
                ['idea_id' => $idea->id, 'user_id' => $u1->id, 'criterion' => $c->value, 'content_version' => 1, 'created_at' => now()],
                ['idea_id' => $idea->id, 'user_id' => $author->id, 'criterion' => $c->value, 'content_version' => 1, 'created_at' => now()],
                ['idea_id' => $idea->id, 'user_id' => $oldUser->id, 'criterion' => $c->value, 'content_version' => 1, 'created_at' => now()->subDays(5)],
            ]);
        }

        \App\Models\Comment::factory()->count(2)->for($idea)->for($u1)->create(['created_at' => now()]);
        \App\Models\Comment::factory()->for($idea)->for($u2)->create(['created_at' => now()]);
        \App\Models\Comment::factory()->for($idea)->for($author)->create(['created_at' => now()]);

        $score = app(HotScoreService::class)->recomputeFor($idea);

        // C: 2 người comment (u1, u2) = 3*2=6; V: 1 người vote (u1) = 1; F: 0
        $this->assertSame(7, $score);
        $this->assertSame(7, $idea->refresh()->hot_score);
    }
}
