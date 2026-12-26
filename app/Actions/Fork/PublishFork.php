<?php

namespace App\Actions\Fork;

use App\Enums\IdeaState;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Models\IdeaFork;
use App\Models\IdeaRevision;
use App\Models\User;
use App\Services\ContentNormalizer;
use App\Services\DuplicateDetector;
use App\Notifications\ForkPublished;
use Illuminate\Support\Facades\DB;

class PublishFork
{
    public function __construct(
        private readonly ContentNormalizer $normalizer,
        private readonly DuplicateDetector $detector,
    ) {}

    /** BR-3.5/3.8 + bảng xử lý xung đột: khoá bài cha, kiểm độ giống, rồi mới xuất bản. */
    public function __invoke(Idea $child, User $user, string $changeSummary): Idea
    {
        $changeSummary = trim($changeSummary);

        if (mb_strlen($changeSummary) < 30 || mb_strlen($changeSummary) > 300) {
            throw new DomainException('Mục "Tôi thay đổi gì" phải từ 30 đến 300 ký tự.');
        }

        if ($child->author_id !== $user->id) {
            throw new DomainException('Chỉ người tạo nháp Fork mới được xuất bản.');
        }

        if ($child->state === IdeaState::Published) {
            return $child;
        }

        $fork = IdeaFork::where('child_idea_id', $child->id)->firstOrFail();

        $published = DB::transaction(function () use ($child, $fork, $changeSummary, $user) {
            $parent = Idea::query()->whereKey($fork->parent_idea_id)->sharedLock()->firstOrFail();

            if ($parent->state === IdeaState::Hidden) {
                throw new DomainException('Bài gốc đang bị ẩn nên chưa xuất bản được. Nháp của bạn vẫn được giữ.');
            }

            $similarity = $this->detector->forkSimilarity($child, $parent);
            if ($similarity >= config('uom.fork_similarity_max')) {
                throw new DomainException('Bản Fork giống bài gốc tới '.round($similarity * 100).'%. Hãy sửa thêm cho khác biệt rõ ràng.');
            }

            $normalized = $this->normalizer->normalize([
                'title' => $child->title,
                'problem' => $child->problem,
                'solution' => $child->solution,
                'audience' => $child->audience,
            ]);

            $updated = DB::table('ideas')
                ->where('id', $child->id)
                ->where('state', IdeaState::Draft->value)
                ->update([
                    'state' => IdeaState::Published->value,
                    'published_at' => now(),
                    'content_version' => 1,
                    'content_hash' => $normalized['content_hash'],
                    'search_text' => $normalized['search_text'],
                    'slug' => $normalized['slug'] ?: $child->slug,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                return $child->refresh();
            }

            IdeaRevision::create([
                'idea_id' => $child->id,
                'version' => 1,
                'title' => $child->title,
                'problem' => $child->problem,
                'solution' => $child->solution,
                'audience' => $child->audience,
            ]);

            DB::table('idea_forks')
                ->where('child_idea_id', $child->id)
                ->update(['change_summary' => $changeSummary, 'published_at' => DB::raw('now()')]);

            DB::table('ideas')->where('id', $parent->id)->increment('fork_count');

            return $child->refresh();
        });

        $this->notifyParentAuthor($published, $fork, $user);

        return $published;
    }

    private function notifyParentAuthor(Idea $child, IdeaFork $fork, User $actor): void
    {
        if (! config('uom.notify_on_comment')) {
            return;
        }

        $parentAuthor = Idea::query()->whereKey($fork->parent_idea_id)->first()?->author;

        if ($parentAuthor !== null && $parentAuthor->id !== $actor->id && $parentAuthor->email !== null) {
            DB::afterCommit(fn () => $parentAuthor->notify(new ForkPublished($child, $actor)));
        }
    }
}
