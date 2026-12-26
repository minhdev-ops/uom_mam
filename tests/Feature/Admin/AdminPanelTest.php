<?php

namespace Tests\Feature\Admin;

use App\Enums\IdeaState;
use App\Enums\UserRole;
use App\Models\Idea;
use App\Models\ModerationLog;
use App\Models\Report;
use App\Models\User;
use App\Actions\Moderation\HideIdea;
use App\Actions\Moderation\MarkDuplicate;
use App\Actions\Moderation\RestoreIdea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_cannot_access_admin_panel(): void
    {
        $member = User::factory()->create(['role' => UserRole::Member]);

        $this->actingAs($member)->get('/admin')->assertForbidden();
        $this->actingAs($member)->get('/admin/ideas')->assertForbidden();
    }

    public function test_moderator_and_admin_can_access_admin_panel(): void
    {
        $moderator = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($moderator)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/ideas')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/tags')->assertOk();
        $this->actingAs($admin)->get('/admin/reports')->assertOk();
    }

    public function test_ban_executes_with_vote_purge_and_logs(): void
    {
        $moderator = User::factory()->moderator()->create();
        $target = User::factory()->create();
        $idea = Idea::factory()->published()->create(['need_count' => 1]);
        \App\Models\Vote::query()->getConnection()->table('votes')->insert([
            'idea_id' => $idea->id, 'user_id' => $target->id, 'criterion' => 'need', 'content_version' => 1, 'created_at' => now(),
        ]);

        app(\App\Actions\Moderation\BanUser::class)($target, $moderator, 'Spam nhiều lần', true);

        $this->assertNotNull($target->refresh()->banned_at);
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('votes')->where('user_id', $target->id)->count());
        $this->assertSame(0, $idea->refresh()->need_count);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'user.ban', 'target_id' => $target->id]);
    }
}
