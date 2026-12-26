<?php

namespace Tests\Feature\Web;

use App\Enums\IdeaState;
use App\Models\Idea;
use App\Models\IdeaFork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ForkTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_create_fork_draft_of_someone_elses_published_idea(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $parent = Idea::factory()->published()->for($author, 'author')->create();
        $parent->revisions()->create([
            'version' => 1,
            'title' => $parent->title,
            'problem' => $parent->problem,
            'solution' => $parent->solution,
            'audience' => $parent->audience,
        ]);

        $this->actingAs($member)->post("/ideas/{$parent->id}/forks")->assertRedirect();

        $fork = IdeaFork::where('parent_idea_id', $parent->id)->firstOrFail();
        $draft = Idea::findOrFail($fork->child_idea_id);

        $this->assertSame(IdeaState::Draft, $draft->state);
        $this->assertSame($member->id, $fork->forked_by);
        $this->assertSame(1, $fork->depth);
    }

    public function test_cannot_fork_own_idea(): void
    {
        $author = User::factory()->create();
        $parent = Idea::factory()->published()->for($author, 'author')->create();

        $this->actingAs($author)->post("/ideas/{$parent->id}/forks")->assertForbidden();
    }

    public function test_publish_requires_change_summary_and_rejects_near_identical_content(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $parent = Idea::factory()->published()->for($author, 'author')->create([
            'title' => 'Bản đồ trạm đổi pin xe máy điện',
            'problem' => str_repeat('Người đi xe máy điện không biết trạm đổi pin gần nhất còn pin hay không. ', 3),
            'solution' => str_repeat('Bản đồ cộng đồng tổng hợp trạm đổi pin theo hãng và trạng thái còn pin. ', 3),
            'audience' => 'Tài xế công nghệ dùng xe máy điện mỗi ngày.',
        ]);
        $parent->revisions()->create([
            'version' => 1, 'title' => $parent->title, 'problem' => $parent->problem,
            'solution' => $parent->solution, 'audience' => $parent->audience,
        ]);
        $parent->forceFill(['search_text' => \Illuminate\Support\Str::ascii(mb_strtolower($parent->title.' '.$parent->problem.' '.$parent->solution.' '.$parent->audience))])->save();

        $this->actingAs($member)->post("/ideas/{$parent->id}/forks")->assertRedirect();
        $draft = Idea::where('author_id', $member->id)->where('state', IdeaState::Draft)->firstOrFail();

        $this->actingAs($member)->post("/forks/{$draft->id}/publish", ['change_summary' => 'Sửa thêm một chút thôi cho khác đi một chút ạ'])
            ->assertSessionHasErrors('change_summary');

        $this->actingAs($member)->post("/forks/{$draft->id}/publish", ['change_summary' => Str::repeat('a', 20)])
            ->assertSessionHasErrors('change_summary');
    }
}
