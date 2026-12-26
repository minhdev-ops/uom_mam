<?php

namespace Tests\Feature\Web;

use App\Models\Showcase;
use App\Models\ShowcaseScreenshot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShowcaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_lists_published_showcases_only(): void
    {
        $author = User::factory()->create();
        $visible = Showcase::factory()->for($author, 'author')->create(['title' => 'Ứng dụng nhắc uống nước cho sinh viên']);
        $hidden = Showcase::factory()->hidden()->for($author, 'author')->create(['title' => 'Sản phẩm đang bị ẩn khỏi trang']);

        $response = $this->get('/trung-bay');

        $response->assertOk();
        $response->assertSee($visible->title);
        $response->assertDontSee($hidden->title);
    }

    public function test_gallery_filters_by_platform(): void
    {
        $author = User::factory()->create();
        $mobile = Showcase::factory()->for($author, 'author')->create(['platform' => 'mobile', 'title' => 'App di động thử nghiệm']);
        $web = Showcase::factory()->for($author, 'author')->create(['platform' => 'web', 'title' => 'Trang web thử nghiệm']);

        $response = $this->get('/trung-bay?platform=mobile');

        $response->assertOk();
        $response->assertSee($mobile->title);
        $response->assertDontSee($web->title);
    }

    public function test_member_can_publish_showcase_with_screenshots(): void
    {
        Storage::fake('public');
        $member = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($member)->post('/trung-bay', [
            'title' => 'Ứng dụng quản lý chi tiêu cho sinh viên',
            'description' => str_repeat('Ứng dụng giúp sinh viên ghi chép thu chi hằng ngày và nhắc tiết kiệm. ', 2),
            'platform' => 'mobile',
            'url' => 'https://example.com/chi-tieu',
            'screenshots' => [
                UploadedFile::fake()->image('man-hinh-1.png', 800, 600),
                UploadedFile::fake()->image('man-hinh-2.jpg', 800, 600),
            ],
        ]);

        $showcase = Showcase::where('author_id', $member->id)->firstOrFail();
        $response->assertRedirect($showcase->pageUrl());

        $this->assertSame('published', $showcase->state);
        $this->assertSame(2, ShowcaseScreenshot::where('showcase_id', $showcase->id)->count());
        foreach ($showcase->screenshots as $shot) {
            Storage::disk('public')->assertExists($shot->path);
        }
    }

    public function test_guest_cannot_create_showcase(): void
    {
        $this->get('/trung-bay/tao')->assertRedirect(route('login'));
        $this->post('/trung-bay', [])->assertRedirect(route('login'));
    }

    public function test_more_than_four_screenshots_is_rejected(): void
    {
        Storage::fake('public');
        $member = User::factory()->create(['email_verified_at' => now()]);

        $files = [];
        for ($i = 0; $i < 5; $i++) {
            $files[] = UploadedFile::fake()->image("anh-{$i}.png", 400, 300);
        }

        $this->actingAs($member)->post('/trung-bay', [
            'title' => 'Ứng dụng nhiều ảnh quá mức cho phép',
            'description' => str_repeat('Mô tả đủ dài để hợp lệ cho bài trưng bày sản phẩm. ', 3),
            'platform' => 'web',
            'url' => 'https://example.com/app',
            'screenshots' => $files,
        ])->assertSessionHasErrors('screenshots');

        $this->assertSame(0, Showcase::count());
    }

    public function test_non_image_and_oversize_files_are_rejected(): void
    {
        Storage::fake('public');
        $member = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($member)->post('/trung-bay', [
            'title' => 'Ứng dụng thử file không phải ảnh',
            'description' => str_repeat('Mô tả đủ dài để hợp lệ cho bài trưng bày sản phẩm. ', 3),
            'platform' => 'web',
            'url' => 'https://example.com/app',
            'screenshots' => [UploadedFile::fake()->create('script.html', 10, 'text/html')],
        ])->assertSessionHasErrors('screenshots.0');

        $this->actingAs($member)->post('/trung-bay', [
            'title' => 'Ứng dụng ảnh quá nặng',
            'description' => str_repeat('Mô tả đủ dài để hợp lệ cho bài trưng bày sản phẩm. ', 3),
            'platform' => 'web',
            'url' => 'https://example.com/app',
            'screenshots' => [UploadedFile::fake()->image('to.png')->size(3000)],
        ])->assertSessionHasErrors('screenshots.0');
    }

    public function test_non_https_link_is_rejected(): void
    {
        $member = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($member)->post('/trung-bay', [
            'title' => 'Ứng dụng link không bảo mật',
            'description' => str_repeat('Mô tả đủ dài để hợp lệ cho bài trưng bày sản phẩm. ', 3),
            'platform' => 'web',
            'url' => 'http://example.com/app',
        ])->assertSessionHasErrors('url');
    }

    public function test_only_owner_can_edit_or_delete_showcase(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $other = User::factory()->create(['email_verified_at' => now()]);
        $showcase = Showcase::factory()->for($owner, 'author')->create();

        $this->actingAs($other)->get("/trung-bay/{$showcase->id}/sua")->assertForbidden();
        $this->actingAs($other)->patch("/trung-bay/{$showcase->id}", [])->assertForbidden();
        $this->actingAs($other)->delete("/trung-bay/{$showcase->id}")->assertForbidden();

        $this->actingAs($owner)->delete("/trung-bay/{$showcase->id}")->assertRedirect(route('showcases.index'));
        $this->assertSame(0, Showcase::count());
    }

    public function test_hidden_showcase_is_not_visible_to_guest(): void
    {
        $showcase = Showcase::factory()->hidden()->create();

        $this->get($showcase->pageUrl())->assertNotFound();
    }

    public function test_moderator_can_hide_and_restore_showcase_with_log(): void
    {
        $mod = User::factory()->moderator()->create();
        $author = User::factory()->create();
        $showcase = Showcase::factory()->for($author, 'author')->create();

        $this->actingAs($mod)->post("/mod/showcases/{$showcase->id}/hide", ['reason' => 'Ảnh không phù hợp'])->assertRedirect();
        $this->assertSame('hidden', $showcase->refresh()->state);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'showcase.hide', 'target_type' => 'showcase', 'target_id' => $showcase->id]);

        $this->actingAs($mod)->post("/mod/showcases/{$showcase->id}/restore", ['reason' => 'Đã kiểm tra lại'])->assertRedirect();
        $this->assertSame('published', $showcase->refresh()->state);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'showcase.restore', 'target_id' => $showcase->id]);
    }

    public function test_member_cannot_moderate_showcase(): void
    {
        $member = User::factory()->create(['email_verified_at' => now()]);
        $showcase = Showcase::factory()->create();

        $this->actingAs($member)->post("/mod/showcases/{$showcase->id}/hide", ['reason' => 'Spam nhiều lần'])->assertForbidden();
        $this->assertSame('published', $showcase->refresh()->state);
    }

    public function test_showcase_can_be_reported(): void
    {
        $member = User::factory()->create(['email_verified_at' => now()]);
        $showcase = Showcase::factory()->create();

        $this->actingAs($member)->post('/reports', [
            'showcase_id' => $showcase->id,
            'reason' => 'Spam',
        ])->assertRedirect();

        $this->assertDatabaseHas('reports', ['showcase_id' => $showcase->id, 'reporter_id' => $member->id]);
    }
}
