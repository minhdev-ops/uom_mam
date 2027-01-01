<?php

namespace Database\Seeders;

use App\Enums\IdeaState;
use App\Enums\ProgressStatus;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\IdeaFork;
use App\Models\IdeaRevision;
use App\Models\Tag;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Seeder;
use App\Services\ContentNormalizer;
use App\Services\HotScoreService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Idea::query()->where('state', IdeaState::Published)->exists()) {
            return;
        }

        $author = User::where('email', 'member@uom.test')->firstOrFail();
        $second = User::where('email', 'member2@uom.test')->firstOrFail();
        $moderator = User::where('email', 'mod@uom.test')->firstOrFail();
        $tags = Tag::orderBy('id')->get();

        $seeds = [
            [
                'title' => 'Sổ tay dinh dưỡng cho sinh viên đi thuê trọ',
                'problem' => 'Sinh viên ở trọ xa nhà thường ăn uống thất thường vì không biết nấu các món rẻ mà đủ chất. Các app hiện có toàn công thức nguyên liệu đắt tiền, không phù hợp bếp nhỏ và ngân sách eo hẹp.',
                'solution' => 'Một sổ tay gọn gàng gợi ý thực đơn 7 ngày theo ngân sách và dụng cụ nấu có sẵn. Chỉ cần chọn số tiền và thiết bị bếp, app tự chia danh sách đi chợ theo ngày, kèm mẹo bảo quản thực phẩm trong tủ lạnh nhỏ.',
                'audience' => 'Sinh viên, người mới đi làm thuê trọ tại các thành phố lớn.',
                'tags' => [1, 3],
                'progress' => ProgressStatus::SeekingFeedback,
                'votes' => ['need' => [1, 2], 'feasible' => [1], 'pay' => [1]],
            ],
            [
                'title' => 'Bản đồ điểm đổi pin xe máy điện quanh thành phố',
                'problem' => 'Người đi xe máy điện hay hoang mang khi pin gần hết mà không biết trạm đổi pin gần nhất còn trống hay không. Các trạm rải rác và thông tin nằm rời rạc trên từng ứng dụng riêng.',
                'solution' => 'Bản đồ cộng đồng tổng hợp mọi trạm đổi pin theo hãng, hiển thị trạng thái còn pin và thời gian chờ. Người dùng gửi cập nhật nhanh khi đến trạm, thuật toán xếp hạng trạm theo độ tin cậy.',
                'audience' => 'Tài xế công nghệ và sinh viên dùng xe máy điện hằng ngày.',
                'tags' => [1, 8],
                'progress' => ProgressStatus::Claimed,
                'votes' => ['need' => [1, 2], 'feasible' => [1, 2], 'pay' => [2]],
            ],
            [
                'title' => 'Lịch thiện nguyện minh bạch cho nhóm sinh viên',
                'problem' => 'Các nhóm sinh viên tổ chức thiện nguyện thường gom tiền và quà trong nhóm chat, dẫn tới khó theo dõi ai đã đóng góp bao nhiêu và quà được phát cho ai.',
                'solution' => 'Một trang lịch chung ghi rõ từng khoản đóng góp và chi tiêu kèm ảnh chứng từ. Mỗi chiến dịch có trang công khai để nhà hảo tâm xem tiến độ và bảng thu chi minh bạch.',
                'audience' => 'Nhóm sinh viên, câu lạc bộ tình nguyện quy mô nhỏ.',
                'tags' => [2, 6],
                'progress' => ProgressStatus::Shipped,
                'product_url' => 'https://example.com/thien-nguyen',
                'votes' => ['need' => [1], 'feasible' => [1, 2], 'pay' => [1, 2]],
            ],
        ];

        $normalizer = app(ContentNormalizer::class);

        foreach ($seeds as $index => $seed) {
            $normalized = $normalizer->normalize($seed);
            $idea = Idea::create([
                'author_id' => $author->id,
                'client_token' => (string) Str::uuid(),
                'title' => $seed['title'],
                'slug' => Str::slug($seed['title']),
                'problem' => $seed['problem'],
                'solution' => $seed['solution'],
                'audience' => $seed['audience'],
                'state' => IdeaState::Published,
                'progress_status' => $seed['progress'],
                'product_url' => $seed['product_url'] ?? null,
                'published_at' => now()->subDays(3 - $index),
                'content_version' => 1,
                'content_hash' => $normalized['content_hash'],
                'search_text' => $normalized['search_text'],
            ]);

            $idea->tags()->sync($seed['tags']);

            $revision = IdeaRevision::create([
                'idea_id' => $idea->id,
                'version' => 1,
                'title' => $idea->title,
                'problem' => $idea->problem,
                'solution' => $idea->solution,
                'audience' => $idea->audience,
            ]);

            foreach ($seed['votes'] as $criterion => $voters) {
                foreach ($voters as $voter) {
                    $userId = $voter === 1 ? $second->id : $moderator->id;
                    if ($userId === $idea->author_id) {
                        continue;
                    }
                    Vote::create([
                        'idea_id' => $idea->id,
                        'user_id' => $userId,
                        'criterion' => $criterion,
                        'content_version' => 1,
                    ]);
                }
            }

            $idea->forceFill([
                'need_count' => DB::table('votes')->where('idea_id', $idea->id)->where('criterion', 'need')->count(),
                'feasible_count' => DB::table('votes')->where('idea_id', $idea->id)->where('criterion', 'feasible')->count(),
                'pay_count' => DB::table('votes')->where('idea_id', $idea->id)->where('criterion', 'pay')->count(),
                'comment_count' => 2,
            ])->save();

            $root = Comment::create([
                'idea_id' => $idea->id,
                'user_id' => $second->id,
                'type' => 'flaw',
                'body' => 'Mình thấy phần chi phí vận hành chưa được nói rõ. Nếu chạy thử 10 nhóm, ai sẽ là người duy trì dữ liệu?',
                'client_token' => (string) Str::uuid(),
            ]);

            Comment::create([
                'idea_id' => $idea->id,
                'user_id' => $author->id,
                'parent_id' => $root->id,
                'body' => 'Cảm ơn bạn, mình sẽ bổ sung phương án giao cho trưởng nhóm của từng câu lạc bộ.',
                'client_token' => (string) Str::uuid(),
            ]);
        }

        $parent = Idea::where('state', IdeaState::Published)->orderBy('id')->first();
        $parentRevision = $parent->revisions()->first();

        $childData = [
            'title' => 'Sổ tay dinh dưỡng sinh viên kèm gợi ý mua sắm theo tuần',
            'problem' => 'Sinh viên ở trọ xa nhà thường ăn uống thất thường vì không biết nấu các món rẻ mà đủ chất. Các app hiện có toàn công thức nguyên liệu đắt tiền, không phù hợp bếp nhỏ và ngân sách eo hẹp.',
            'solution' => 'Sổ tay gợi ý thực đơn theo ngân sách và dụng cụ bếp, đồng thời tạo danh sách mua sắm theo tuần và nhắc giảm lãng phí bằng cách gợi ý món cho nguyên liệu còn thừa. Có chế độ chia sẻ thực đơn với bạn cùng phòng.',
            'audience' => 'Sinh viên, người mới đi làm thuê trọ tại các thành phố lớn.',
        ];
        $childNormalized = $normalizer->normalize($childData);
        $child = Idea::create([
            'author_id' => $second->id,
            'client_token' => (string) Str::uuid(),
            'title' => $childData['title'],
            'slug' => 'so-tay-dinh-duong-sinh-vien-kem-goi-y-mua-sam',
            'problem' => $childData['problem'],
            'solution' => $childData['solution'],
            'audience' => $childData['audience'],
            'state' => IdeaState::Published,
            'progress_status' => ProgressStatus::Claimed,
            'published_at' => now()->subDay(),
            'content_version' => 1,
            'content_hash' => $childNormalized['content_hash'],
            'search_text' => $childNormalized['search_text'],
        ]);
        $child->tags()->sync([1, 3]);

        IdeaRevision::create([
            'idea_id' => $child->id,
            'version' => 1,
            'title' => $child->title,
            'problem' => $child->problem,
            'solution' => $child->solution,
            'audience' => $child->audience,
        ]);

        // child pub
        IdeaFork::create([
            'child_idea_id' => $child->id,
            'parent_idea_id' => $parent->id,
            'root_idea_id' => $parent->id,
            'source_revision_id' => $parentRevision->id,
            'forked_by' => $second->id,
            'depth' => 1,
            'change_summary' => 'Thêm danh sách mua sắm theo tuần, chế độ chia sẻ với bạn cùng phòng và gợi ý món từ nguyên liệu còn thừa.',
            'published_at' => $child->published_at,
        ]);

        $parent->forceFill(['fork_count' => 1])->save();
        $child->forceFill(['comment_count' => 2])->save();
        Comment::create([
            'idea_id' => $child->id,
            'user_id' => $author->id,
            'type' => 'suggestion',
            'body' => 'Hay quá! Mình góp ý thêm phần gợi ý nấu ăn theo từng ngày trong tuần.',
            'client_token' => (string) Str::uuid(),
        ]);
        Comment::create([
            'idea_id' => $child->id,
            'user_id' => $second->id,
            'parent_id' => Comment::where('idea_id', $child->id)->value('id'),
            'body' => 'Cảm ơn bạn, mình sẽ thêm phần lịch nấu theo ngày.',
            'client_token' => (string) Str::uuid(),
        ]);

        $this->seedShowcases($author, $second);

        app(HotScoreService::class)->recompute();
    }

    private function seedShowcases(User $author, User $second): void
    {
        if (\App\Models\Showcase::query()->exists()) {
            return;
        }

        $items = [
            [
                'author_id' => $author->id,
                'title' => 'Sổ tay dinh dưỡng sinh viên — bản web',
                'slug' => 'so-tay-dinh-duong-sinh-vien-ban-web',
                'description' => 'Bản web của sổ tay dinh dưỡng: chọn ngân sách theo tuần, nhận thực đơn 7 ngày kèm danh sách đi chợ, và mẹo bảo quản thực phẩm trong tủ lạnh nhỏ của phòng trọ. Hiện hỗ trợ đầy đủ trên điện thoại.',
                'platform' => 'web',
                'url' => 'https://example.com/so-tay-dinh-duong',
                'days_ago' => 2,
            ],
            [
                'author_id' => $second->id,
                'title' => 'Chợ đồ cũ cho sinh viên — ứng dụng di động',
                'slug' => 'cho-do-cu-cho-sinh-vien-ung-dung-di-dong',
                'description' => 'Ứng dụng đăng bán và tìm mua đồ cũ trong ký túc xá: sách, quạt, nồi cơm điện… Mọi bài đăng có ảnh chụp rõ ràng và vị trí khu trọ để giao dịch nhanh gọn, an toàn hơn.',
                'platform' => 'mobile',
                'url' => 'https://example.com/cho-do-cu',
                'days_ago' => 1,
            ],
        ];

        foreach ($items as $item) {
            \App\Models\Showcase::create([
                'author_id' => $item['author_id'],
                'title' => $item['title'],
                'slug' => $item['slug'],
                'description' => $item['description'],
                'platform' => $item['platform'],
                'url' => $item['url'],
                'state' => 'published',
                'published_at' => now()->subDays($item['days_ago']),
            ]);
        }
    }
}
