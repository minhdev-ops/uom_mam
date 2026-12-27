<?php

namespace Tests\Feature\Web;

use App\Enums\IdeaState;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdeaModerationTest extends TestCase
{
    use RefreshDatabase;

    private function publishPayload(Idea $idea): array
    {
        return [
            'title' => 'Sổ tay dinh dưỡng cho sinh viên đi thuê trọ',
            'problem' => str_repeat('Sinh viên ở trọ không biết nấu gì rẻ mà đủ chất mỗi ngày. ', 3),
            'solution' => str_repeat('Ứng dụng gợi ý thực đơn theo tuần dựa trên ngân sách và nguyên liệu gần chợ. ', 3),
            'audience' => 'Sinh viên đại học sống xa nhà ở thành phố lớn.',
            'lock_version' => $idea->lock_version,
        ];
    }

    private function makeDraft(User $author, array $extra = []): Idea
    {
        $idea = Idea::factory()->for($author, 'author')->create($extra);
        $tags = \App\Models\Tag::factory()->create();
        $idea->tags()->attach($tags);

        return $idea->refresh();
    }

    public function test_submitting_idea_moves_to_pending_and_hides_from_feed(): void
    {
        $author = User::factory()->create();
        $idea = $this->makeDraft($author);

        $this->actingAs($author)->post("/ideas/{$idea->id}/publish")->assertRedirect();

        $idea->refresh();
        $this->assertSame(IdeaState::Pending, $idea->state);
        $this->get('/')->assertDontSee($idea->title);
        $this->actingAs($author)->get("/ideas/{$idea->id}/edit")->assertOk()->assertSee('Đang chờ kiểm duyệt');
    }

    public function test_pending_idea_cannot_be_edited_or_resubmitted(): void
    {
        $author = User::factory()->create();
        $idea = $this->makeDraft($author);
        $this->actingAs($author)->post("/ideas/{$idea->id}/publish");

        $this->actingAs($author)->patch("/ideas/{$idea->id}", $this->publishPayload($idea->refresh()))
            ->assertSessionHasErrors('content');
        $this->actingAs($author)->post("/ideas/{$idea->id}/publish")->assertForbidden();
    }

    public function test_pending_idea_is_visible_to_author_but_not_guests(): void
    {
        $author = User::factory()->create();
        $idea = $this->makeDraft($author);
        $this->actingAs($author)->post("/ideas/{$idea->id}/publish");
        $idea->refresh();

        $this->actingAs($author)->get($idea->url())->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get($idea->url())->assertNotFound();
    }

    public function test_staff_approve_publishes_idea(): void
    {
        $author = User::factory()->create();
        $mod = User::factory()->moderator()->create();
        $idea = $this->makeDraft($author);
        $this->actingAs($author)->post("/ideas/{$idea->id}/publish");

        $this->actingAs($mod)->post("/mod/ideas/{$idea->id}/approve")->assertRedirect();

        $idea->refresh();
        $this->assertSame(IdeaState::Published, $idea->state);
        $this->assertNotNull($idea->published_at);
        $this->get('/')->assertSee($idea->title);
    }

    public function test_staff_reject_returns_idea_to_draft_with_reason(): void
    {
        $author = User::factory()->create();
        $mod = User::factory()->moderator()->create();
        $idea = $this->makeDraft($author);
        $this->actingAs($author)->post("/ideas/{$idea->id}/publish");

        $this->actingAs($mod)->post("/mod/ideas/{$idea->id}/reject", ['reason' => 'Thiếu thông tin liên hệ'])->assertRedirect();

        $this->assertSame(IdeaState::Draft, $idea->refresh()->state);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'idea.reject', 'target_id' => $idea->id, 'reason' => 'Thiếu thông tin liên hệ']);
        $this->actingAs($author)->get("/ideas/{$idea->id}/edit")->assertOk()->assertSee('Gửi duyệt');
    }

    public function test_member_cannot_approve_or_reject(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $idea = $this->makeDraft($author);
        $this->actingAs($author)->post("/ideas/{$idea->id}/publish");

        $this->actingAs($member)->post("/mod/ideas/{$idea->id}/approve")->assertForbidden();
        $this->actingAs($member)->post("/mod/ideas/{$idea->id}/reject", ['reason' => 'Không đồng ý'])->assertForbidden();
        $this->assertSame(IdeaState::Pending, $idea->refresh()->state);
    }

    public function test_anonymous_idea_hides_author_on_public_pages(): void
    {
        $author = User::factory()->create(['name' => 'Tác Giả Bí Mật', 'username' => 'bi_mat']);
        $idea = Idea::factory()->published()->for($author, 'author')->create([
            'title' => 'Ý tưởng ẩn danh thử nghiệm',
            'is_anonymous' => true,
        ]);

        $this->get('/')->assertSee('Ý tưởng ẩn danh thử nghiệm')->assertSee('Ẩn danh')->assertDontSee('Tác Giả Bí Mật');
        $this->get($idea->url())->assertSee('Ẩn danh')->assertDontSee('Tác Giả Bí Mật')->assertDontSee('@bi_mat');
    }

    public function test_author_can_toggle_anonymous_on_own_idea(): void
    {
        $author = User::factory()->create(['name' => 'Tác Giả Thật']);
        $idea = $this->makeDraft($author);

        $payload = $this->publishPayload($idea) + ['is_anonymous' => '1'];
        $this->actingAs($author)->patch("/ideas/{$idea->id}", $payload)->assertSessionHasNoErrors();

        $this->assertTrue($idea->refresh()->is_anonymous);
        $this->actingAs($author)->post("/ideas/{$idea->id}/publish");
        $mod = User::factory()->moderator()->create();
        $this->actingAs($mod)->post("/mod/ideas/{$idea->id}/approve");
        $this->app['auth']->forgetGuards();
        $this->get($idea->refresh()->url())->assertSee('Ẩn danh')->assertDontSee('Tác Giả Thật');
    }
}
