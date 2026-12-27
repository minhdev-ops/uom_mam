<?php

namespace App\Actions\Idea;

use App\Enums\IdeaState;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Models\IdeaRevision;
use App\Models\User;
use App\Services\ContentNormalizer;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PublishIdea
{
    public function __construct(private readonly ContentNormalizer $normalizer) {}

    /**
     * AC-1.3: gửi xuất bản 2 lần chỉ tạo 1 kết quả.
     * BR-1.7: lần xuất bản đầu lưu revision 1; mỗi sửa nội dung đã xuất bản tăng content_version + snapshot.
     * Trả ['idea' => Idea, 'duplicate_of' => ?Idea].
     */
    public function __invoke(Idea $idea, User $user): array
    {
        if ($idea->author_id !== $user->id) {
            throw new DomainException('Chỉ chủ bài mới được xuất bản.');
        }

        if ($idea->state === IdeaState::Published || $idea->state === IdeaState::Pending) {
            return ['idea' => $idea, 'duplicate_of' => null];
        }

        if ($idea->state !== IdeaState::Draft) {
            throw new DomainException('Chỉ bài nháp mới xuất bản được.');
        }

        $data = [
            'title' => trim((string) $idea->title),
            'problem' => trim((string) $idea->problem),
            'solution' => trim((string) $idea->solution),
            'audience' => trim((string) $idea->audience),
        ];

        $this->validatePublishedFields($idea, $data);

        $normalized = $this->normalizer->normalize($data);

        try {
            return DB::transaction(function () use ($idea, $data, $normalized) {
                $updated = DB::table('ideas')
                    ->where('id', $idea->id)
                    ->where('state', IdeaState::Draft->value)
                    ->update([
                        'state' => IdeaState::Pending->value,
                        'published_at' => now(),
                        'content_version' => 1,
                        'content_hash' => $normalized['content_hash'],
                        'search_text' => $normalized['search_text'],
                        'slug' => $normalized['slug'] ?: $idea->slug,
                        'updated_at' => now(),
                    ]);

                if ($updated === 0) {
                    return ['idea' => $idea->refresh(), 'duplicate_of' => null];
                }

                IdeaRevision::updateOrCreate(
                    ['idea_id' => $idea->id, 'version' => 1],
                    [
                        'title' => $data['title'],
                        'problem' => $data['problem'],
                        'solution' => $data['solution'],
                        'audience' => $data['audience'],
                    ]
                );

                return ['idea' => $idea->refresh(), 'duplicate_of' => null];
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23505' && str_contains($e->getMessage(), 'ideas_no_repost')) {
                $existing = Idea::query()
                    ->where('author_id', $idea->author_id)
                    ->where('content_hash', $normalized['content_hash'])
                    ->whereIn('state', [IdeaState::Pending, IdeaState::Published])
                    ->first();

                return ['idea' => $idea->refresh(), 'duplicate_of' => $existing];
            }
            throw $e;
        }
    }

    private function validatePublishedFields(Idea $idea, array $data): void
    {
        $errors = [];

        $len = fn (string $s) => mb_strlen($s);
        if ($len($data['title']) < 10 || $len($data['title']) > 100) {
            $errors[] = 'Tiêu đề phải từ 10 đến 100 ký tự.';
        }
        if ($len($data['problem']) < 50 || $len($data['problem']) > 1000) {
            $errors[] = 'Vấn đề phải từ 50 đến 1.000 ký tự.';
        }
        if ($len($data['solution']) < 50 || $len($data['solution']) > 2000) {
            $errors[] = 'Giải pháp phải từ 50 đến 2.000 ký tự.';
        }
        if ($len($data['audience']) < 20 || $len($data['audience']) > 500) {
            $errors[] = 'Đối tượng hưởng lợi phải từ 20 đến 500 ký tự.';
        }
        if ($idea->tags()->count() < 1 || $idea->tags()->count() > 3) {
            $errors[] = 'Chọn từ 1 đến 3 tag lĩnh vực.';
        }
        if ($idea->progress_status->value === 'shipped' && ! $idea->product_url) {
            $errors[] = 'Cần nhập link sản phẩm khi chuyển sang "Đã ra sản phẩm".';
        }

        if ($errors !== []) {
            throw new DomainException(implode(' ', $errors), 'VALIDATION');
        }
    }
}
