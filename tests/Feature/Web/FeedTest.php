<?php

namespace Tests\Feature\Web;

use App\Enums\IdeaState;
use App\Models\Idea;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_shows_published_ideas_only(): void
    {
        $author = User::factory()->create();
        $published = Idea::factory()->published()->for($author, 'author')->create(['title' => 'Ý tưởng đã xuất bản thật hay']);
        $draft = Idea::factory()->for($author, 'author')->create(['title' => 'Ý tưởng còn nháp chưa xuất bản']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee($published->title);
        $response->assertDontSee($draft->title);
    }

    public function test_feed_filters_by_tag_slug(): void
    {
        $author = User::factory()->create();
        $tagA = Tag::factory()->create(['slug' => 'giao-duc']);
        $tagB = Tag::factory()->create(['slug' => 'suc-khoe']);

        $withTag = Idea::factory()->published()->for($author, 'author')->create(['title' => 'Bài có tag giáo dục']);
        $withTag->tags()->attach($tagA);

        $other = Idea::factory()->published()->for($author, 'author')->create(['title' => 'Bài có tag sức khoẻ']);
        $other->tags()->attach($tagB);

        $response = $this->get('/?tags=giao-duc');

        $response->assertOk();
        $response->assertSee($withTag->title);
        $response->assertDontSee($other->title);
    }

    public function test_feed_sorts_pay_tab_by_pay_count(): void
    {
        $author = User::factory()->create();
        $low = Idea::factory()->published()->for($author, 'author')->create(['title' => 'Bài ít phiếu trả tiền', 'pay_count' => 1]);
        $high = Idea::factory()->published()->for($author, 'author')->create(['title' => 'Bài nhiều phiếu trả tiền', 'pay_count' => 9]);

        $response = $this->get('/?sort=pay');

        $response->assertOk();
        $response->assertSeeInOrder([$high->title, $low->title]);
    }

    public function test_feed_hides_hidden_ideas(): void
    {
        $idea = Idea::factory()->hidden()->create(['title' => 'Bài đang bị ẩn khỏi feed']);

        $this->get('/')->assertOk()->assertDontSee($idea->title);
    }
}
