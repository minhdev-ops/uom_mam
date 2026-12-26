<?php

namespace Tests\Feature\Web;

use App\Enums\CommentType;
use App\Enums\IdeaState;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_put_vote_increments_counter_once_and_is_idempotent(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $idea = Idea::factory()->published()->for($author, 'author')->create();

        $this->actingAs($voter)->putJson("/ideas/{$idea->id}/votes/need")->assertOk()->assertJson(['count' => 1, 'active' => true]);
        $this->actingAs($voter)->putJson("/ideas/{$idea->id}/votes/need")->assertOk()->assertJson(['count' => 1, 'active' => true]);

        $this->assertSame(1, $idea->refresh()->need_count);
    }

    public function test_author_cannot_vote_own_idea(): void
    {
        $author = User::factory()->create();
        $idea = Idea::factory()->published()->for($author, 'author')->create();

        $this->actingAs($author)->putJson("/ideas/{$idea->id}/votes/need")->assertForbidden();
    }

    public function test_guest_cannot_vote(): void
    {
        $idea = Idea::factory()->published()->create();

        $this->putJson("/ideas/{$idea->id}/votes/need")->assertUnauthorized();
    }

    public function test_delete_vote_decrements_counter(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $idea = Idea::factory()->published()->for($author, 'author')->create();

        $this->actingAs($voter)->putJson("/ideas/{$idea->id}/votes/pay")->assertOk();
        $this->actingAs($voter)->deleteJson("/ideas/{$idea->id}/votes/pay")->assertOk()->assertJson(['count' => 0, 'active' => false]);

        $this->assertSame(0, $idea->refresh()->pay_count);
    }

    public function test_invalid_criterion_is_404(): void
    {
        $voter = User::factory()->create();
        $idea = Idea::factory()->published()->create();

        $this->actingAs($voter)->putJson("/ideas/{$idea->id}/votes/khong-co")->assertNotFound();
    }

    public function test_comment_requires_type_for_root_and_reply_stays_level_two(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $other = User::factory()->create();
        $idea = Idea::factory()->published()->for($author, 'author')->create();

        $this->actingAs($member)->post("/ideas/{$idea->id}/comments", ['body' => 'Một bình luận đủ dài để hợp lệ'])
            ->assertSessionHasErrors('body');

        $this->actingAs($member)->post("/ideas/{$idea->id}/comments", [
            'body' => 'Góp ý này đủ dài để hợp lệ nhé',
            'type' => CommentType::Suggestion->value,
        ])->assertRedirect();

        $root = Comment::where('idea_id', $idea->id)->firstOrFail();
        $this->assertSame(CommentType::Suggestion, $root->type);

        $this->actingAs($other)->post("/ideas/{$idea->id}/comments", [
            'body' => 'Trả lời bình luận này đủ dài nhé',
            'parent_id' => $root->id,
        ])->assertRedirect();

        $reply = Comment::where('parent_id', $root->id)->firstOrFail();
        $this->assertNull($reply->type);

        $this->actingAs($member)->post("/ideas/{$idea->id}/comments", [
            'body' => 'Trả lời một câu trả lời đủ dài nhé',
            'parent_id' => $reply->id,
        ])->assertRedirect();

        $nested = Comment::where('parent_id', $root->id)->where('user_id', $member->id)->firstOrFail();
        $this->assertSame($root->id, $nested->parent_id);
    }

    public function test_hidden_comments_are_not_rendered(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $idea = Idea::factory()->published()->for($author, 'author')->create();
        Comment::factory()->for($idea)->for($member)->create(['body' => 'Bình luận đã bị ẩn bởi kiểm duyệt viên', 'hidden_at' => now()]);

        $this->get($idea->url())->assertOk()->assertDontSee('Bình luận đã bị ẩn bởi kiểm duyệt viên');
    }
}
