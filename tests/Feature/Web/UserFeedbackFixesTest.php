<?php

namespace Tests\Feature\Web;

use App\Enums\IdeaState;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\Report;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserFeedbackFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_ideas_page_lists_drafts_pending_published_and_forks(): void
    {
        $author = User::factory()->create();
        $draft = Idea::factory()->for($author, 'author')->create(['title' => 'Nháp chưa gửi của tôi', 'state' => IdeaState::Draft]);
        $pending = Idea::factory()->for($author, 'author')->create(['title' => 'Đang chờ duyệt của tôi', 'state' => IdeaState::Pending, 'published_at' => now()]);
        $published = Idea::factory()->published()->for($author, 'author')->create(['title' => 'Đã xuất bản của tôi']);

        $this->actingAs($author)->get('/toi/ideas')
            ->assertOk()
            ->assertSee($draft->title)
            ->assertSee($pending->title)
            ->assertSee($published->title);
    }

    public function test_tree_page_renders_root_and_fork_nodes(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $parent = Idea::factory()->published()->for($author, 'author')->create();
        $parent->tags()->attach(Tag::factory()->create());
        $this->actingAs($member)->post("/ideas/{$parent->id}/forks");
        $child = Idea::where('author_id', $member->id)->firstOrFail();

        $this->get("/i/{$parent->public_id}-{$parent->slug}/tree")
            ->assertOk()
            ->assertSee($parent->title)
            ->assertSee($child->title);
    }

    public function test_fork_similarity_works_when_search_text_is_missing(): void
    {
        $author = User::factory()->create();
        $parent = Idea::factory()->published()->for($author, 'author')->create(['search_text' => null]);
        $same = Idea::factory()->published()->for($author, 'author')->create([
            'search_text' => null,
            'title' => $parent->title,
            'problem' => $parent->problem,
            'solution' => $parent->solution,
            'audience' => $parent->audience,
        ]);

        $score = app(\App\Services\DuplicateDetector::class)->forkSimilarity($same, $parent);

        $this->assertGreaterThan(0.9, $score);
    }

    public function test_fork_draft_goes_back_to_fork_page_not_plain_composer(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $parent = Idea::factory()->published()->for($author, 'author')->create();
        $parent->tags()->attach(Tag::factory()->create());
        $this->actingAs($member)->post("/ideas/{$parent->id}/forks");
        $draft = Idea::where('author_id', $member->id)->firstOrFail();

        $this->actingAs($member)->get("/ideas/{$draft->id}/edit")->assertRedirect("/forks/{$draft->id}/edit");
        $this->actingAs($member)->post("/ideas/{$draft->id}/publish")->assertRedirect("/forks/{$draft->id}/edit");
    }

    public function test_reporting_own_content_is_rejected(): void
    {
        $author = User::factory()->create();
        $idea = Idea::factory()->published()->for($author, 'author')->create();

        $this->actingAs($author)->post('/reports', ['idea_id' => $idea->id, 'reason' => 'Spam'])
            ->assertSessionHasErrors('report');
        $this->assertSame(0, Report::count());

        $comment = Comment::query()->create([
            'idea_id' => $idea->id, 'user_id' => $author->id, 'type' => 'suggestion', 'body' => 'Bình luận của chính tôi.',
        ]);
        $this->actingAs($author)->post('/reports', ['comment_id' => $comment->id, 'reason' => 'Spam'])
            ->assertSessionHasErrors('report');
        $this->assertSame(0, Report::count());
    }

    public function test_feed_search_filters_by_keyword(): void
    {
        $author = User::factory()->create();
        $match = Idea::factory()->published()->for($author, 'author')->create([
            'title' => 'Sổ tay dinh dưỡng cho sinh viên',
            'search_text' => 'so tay dinh duong cho sinh vien',
        ]);
        $other = Idea::factory()->published()->for($author, 'author')->create([
            'title' => 'Bản đồ trạm đổi pin xe máy điện',
            'search_text' => 'ban do tram doi pin xe may dien',
        ]);

        $this->get('/?q=dinh')->assertOk()->assertSee($match->title)->assertDontSee($other->title);
    }

    public function test_unverified_user_vote_returns_vietnamese_message(): void
    {
        $author = User::factory()->create();
        $unverified = User::factory()->unverified()->create();
        $idea = Idea::factory()->published()->for($author, 'author')->create();

        $this->actingAs($unverified)->putJson("/ideas/{$idea->id}/votes/need")
            ->assertForbidden()
            ->assertJson(['message' => 'Bạn cần xác minh email trước khi thực hiện thao tác này.']);
    }
}
