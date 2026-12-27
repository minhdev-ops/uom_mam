<?php

namespace Tests\Feature\Web;

use App\Enums\IdeaState;
use App\Models\Idea;
use App\Models\IdeaFork;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class PreProductionFixesTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Idea $idea, string $title = 'Sổ tay dinh dưỡng cho sinh viên đi thuê trọ'): array
    {
        return [
            'title' => $title,
            'problem' => str_repeat('Sinh viên ở trọ không biết nấu gì rẻ mà đủ chất mỗi ngày. ', 3),
            'solution' => str_repeat('Ứng dụng gợi ý thực đơn theo tuần dựa trên ngân sách và nguyên liệu gần chợ. ', 3),
            'audience' => 'Sinh viên đại học sống xa nhà ở thành phố lớn.',
            'lock_version' => $idea->lock_version,
        ];
    }

    private function draftWithTag(User $author, array $extra = []): Idea
    {
        $idea = Idea::factory()->for($author, 'author')->create($extra);
        $idea->tags()->attach(Tag::factory()->create());

        return $idea->fresh();
    }

    public function test_rejected_idea_can_be_resubmitted_and_approved(): void
    {
        $author = User::factory()->create();
        $mod = User::factory()->moderator()->create();
        $idea = $this->draftWithTag($author);

        $this->actingAs($author)->post("/ideas/{$idea->id}/publish");
        $this->actingAs($mod)->post("/mod/ideas/{$idea->id}/reject", ['reason' => 'Cần bổ sung thêm chi tiết']);
        $this->assertSame(IdeaState::Draft, $idea->refresh()->state);

        $this->actingAs($author)->post("/ideas/{$idea->id}/publish")->assertRedirect();
        $this->assertSame(IdeaState::Pending, $idea->refresh()->state);

        $this->actingAs($mod)->post("/mod/ideas/{$idea->id}/approve")->assertRedirect();
        $this->assertSame(IdeaState::Published, $idea->refresh()->state);
    }

    public function test_pending_fork_blocks_second_fork_gracefully(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();
        $parent = Idea::factory()->published()->for($author, 'author')->create();
        $parent->tags()->attach(Tag::factory()->create());

        $this->actingAs($member)->post("/ideas/{$parent->id}/forks");
        $draft = Idea::where('author_id', $member->id)->firstOrFail();
        $draft->update(['title' => 'Bản Fork khác biệt rõ ràng hơn hẳn']);
        $draft->forceFill(['state' => IdeaState::Pending, 'published_at' => now()])->save();

        $this->actingAs($member)->post("/ideas/{$parent->id}/forks")
            ->assertSessionHasErrors('fork');
    }

    public function test_banned_moderator_loses_web_moderation_access(): void
    {
        $author = User::factory()->create();
        $mod = User::factory()->moderator()->create(['banned_at' => now()]);
        $idea = Idea::factory()->published()->for($author, 'author')->create();

        $this->actingAs($mod)->get('/mod')->assertForbidden();
        $this->actingAs($mod)->post("/mod/ideas/{$idea->id}/lock", ['reason' => 'Khoá thử'])->assertForbidden();
    }

    public function test_google_login_does_not_link_unverified_existing_email(): void
    {
        config()->set('services.google.client_id', 'test-client');
        $existing = User::factory()->unverified()->create(['email' => 'victim@gmail.com']);

        $googleUser = Mockery::mock();
        $googleUser->shouldReceive('getId')->andReturn('google-777');
        $googleUser->shouldReceive('getEmail')->andReturn('victim@gmail.com');
        $googleUser->shouldReceive('getName')->andReturn('Victim');

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertNull($existing->refresh()->google_id);
        $this->assertGuest();
    }

    public function test_anonymous_parent_username_is_hidden_on_fork_page(): void
    {
        $author = User::factory()->create(['name' => 'Cha Bí Mật', 'username' => 'cha_bi_mat']);
        $member = User::factory()->create();
        $parent = Idea::factory()->published()->for($author, 'author')->create(['is_anonymous' => true]);
        $parent->tags()->attach(Tag::factory()->create());

        $this->actingAs($member)->post("/ideas/{$parent->id}/forks");
        $draft = Idea::where('author_id', $member->id)->firstOrFail();

        $this->actingAs($member)->get("/forks/{$draft->id}/edit")
            ->assertOk()
            ->assertSee('Ẩn danh')
            ->assertDontSee('@cha_bi_mat');
    }

    public function test_deleting_account_invalidates_remember_token(): void
    {
        $user = User::factory()->create();
        $old = $user->remember_token;

        $this->actingAs($user)->delete('/cai-dat/tai-khoan', [
            'password' => 'password',
            'confirm_delete' => '1',
        ])->assertRedirect('/');

        $this->assertNotSame($old, User::find($user->id)->remember_token);
    }

    public function test_clearing_product_url_on_shipped_idea_is_rejected_cleanly(): void
    {
        $author = User::factory()->create();
        $idea = Idea::factory()->shipped()->for($author, 'author')->create();

        $this->actingAs($author)->patch("/ideas/{$idea->id}", [
            'title' => $idea->title,
            'problem' => $idea->problem,
            'solution' => $idea->solution,
            'audience' => $idea->audience,
            'product_url' => '',
            'lock_version' => $idea->fresh()->lock_version,
        ])->assertSessionHasErrors('content');

        $this->assertNotNull($idea->refresh()->product_url);
    }

    public function test_published_edit_bumps_content_version_and_snapshot(): void
    {
        $author = User::factory()->create();
        $idea = Idea::factory()->published()->for($author, 'author')->create(['content_version' => 1]);
        $idea->revisions()->create([
            'version' => 1, 'title' => $idea->title, 'problem' => $idea->problem,
            'solution' => $idea->solution, 'audience' => $idea->audience,
        ]);

        $this->actingAs($author)->patch("/ideas/{$idea->id}", [
            'title' => $idea->title,
            'problem' => $idea->problem.' Bổ sung thêm chi tiết mới.',
            'solution' => $idea->solution,
            'audience' => $idea->audience,
            'lock_version' => $idea->fresh()->lock_version,
        ])->assertSessionHasNoErrors();

        $idea->refresh();
        $this->assertSame(2, $idea->content_version);
        $this->assertDatabaseHas('idea_revisions', ['idea_id' => $idea->id, 'version' => 2]);
    }
}
