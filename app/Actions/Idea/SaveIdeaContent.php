<?php

namespace App\Actions\Idea;

use App\Enums\IdeaState;
use App\Exceptions\DomainException;
use App\Exceptions\LockConflictException;
use App\Models\Idea;
use App\Models\User;
use App\Services\ContentNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaveIdeaContent
{
    public function __construct(private readonly ContentNormalizer $normalizer) {}

    /**
     * BR-1.3: lưu kèm lock_version; lệch thì ném LockConflictException (409).
     * Không cho sửa nội dung sau khi xuất bản nếu là staff (BR-A2) — chỉ chủ bài.
     */
    public function __invoke(Idea $idea, User $user, array $data, ?int $expectedLockVersion = null): Idea
    {
        if ($idea->author_id !== $user->id) {
            throw new DomainException('Chỉ chủ bài mới được sửa ý tưởng này.');
        }

        if ($idea->state === IdeaState::Hidden || $idea->state === IdeaState::Deleted) {
            throw new DomainException('Bài đang bị ẩn hoặc đã xoá nên không sửa được.');
        }

        if ($idea->state === IdeaState::Pending) {
            throw new DomainException('Bài đang chờ kiểm duyệt nên chưa sửa được.');
        }

        $lockVersion = $expectedLockVersion ?? $idea->lock_version;

        try {
            return DB::transaction(function () use ($idea, $data, $lockVersion) {
            $fresh = Idea::query()->whereKey($idea->id)->lockForUpdate()->firstOrFail();

            if ($fresh->lock_version !== $lockVersion) {
                throw new LockConflictException($fresh->lock_version);
            }

            $payload = [
                'title' => isset($data['title']) ? trim((string) $data['title']) : $fresh->title,
                'problem' => isset($data['problem']) ? trim((string) $data['problem']) : $fresh->problem,
                'solution' => isset($data['solution']) ? trim((string) $data['solution']) : $fresh->solution,
                'audience' => isset($data['audience']) ? trim((string) $data['audience']) : $fresh->audience,
                'product_url' => array_key_exists('product_url', $data) ? ($data['product_url'] ?: null) : $fresh->product_url,
                'is_anonymous' => array_key_exists('is_anonymous', $data) ? (bool) $data['is_anonymous'] : $fresh->is_anonymous,
            ];

            if ($fresh->progress_status === \App\Enums\ProgressStatus::Shipped && ($payload['product_url'] === null || $payload['product_url'] === '')) {
                throw new DomainException('Bài đang ở trạng thái “Đã ra sản phẩm” nên cần giữ link sản phẩm.');
            }

            $normalized = $this->normalizer->normalize($payload);
            $isPublished = $fresh->state === IdeaState::Published;
            $nextVersion = $isPublished ? $fresh->content_version + 1 : $fresh->content_version;

            $updated = DB::table('ideas')
                ->where('id', $fresh->id)
                ->where('lock_version', $lockVersion)
                ->update([
                    'title' => $payload['title'],
                    'problem' => $payload['problem'],
                    'solution' => $payload['solution'],
                    'audience' => $payload['audience'],
                    'product_url' => $payload['product_url'],
                    'is_anonymous' => $payload['is_anonymous'],
                    'slug' => $normalized['slug'] ?: $fresh->slug,
                    'content_hash' => $normalized['content_hash'],
                    'search_text' => $normalized['search_text'],
                    'content_version' => $nextVersion,
                    'lock_version' => $lockVersion + 1,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                throw new LockConflictException($fresh->lock_version);
            }

            if (isset($data['tag_ids']) && is_array($data['tag_ids'])) {
                $fresh->tags()->sync(array_slice(array_map('intval', $data['tag_ids']), 0, 3));
            }

            if ($isPublished && $nextVersion > $fresh->content_version) {
                \App\Models\IdeaRevision::updateOrCreate(
                    ['idea_id' => $fresh->id, 'version' => $nextVersion],
                    [
                        'title' => $payload['title'],
                        'problem' => $payload['problem'],
                        'solution' => $payload['solution'],
                        'audience' => $payload['audience'],
                    ]
                );
            }

            return $fresh->refresh();
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23505') {
                throw new DomainException('Nội dung này trùng với một bài đã xuất bản của bạn. Sửa cho khác đi nhé.');
            }
            if (($e->errorInfo[0] ?? null) === '23514') {
                throw new DomainException('Nội dung chưa hợp lệ với trạng thái tiến độ hiện tại.');
            }
            throw $e;
        }
    }
}
