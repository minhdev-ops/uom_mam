<?php

namespace App\Actions\Fork;

use App\Enums\IdeaState;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Models\IdeaFork;
use App\Models\User;
use Illuminate\Support\Str;

class CreateForkDraft
{
    /**
     * BR-3.2/3.3/3.4: chỉ Fork bài published của người khác; sâu tối đa 10;
     * mỗi người 1 nháp Fork trên một bài cha — bấm lại thì mở nháp cũ.
     */
    public function __invoke(Idea $parent, User $user): Idea
    {
        if ($parent->state !== IdeaState::Published) {
            throw new DomainException('Chỉ Fork được bài đã xuất bản.');
        }

        if ($parent->author_id === $user->id) {
            throw new DomainException('Không Fork bài của chính mình — hãy sửa trực tiếp.');
        }

        $existingFork = IdeaFork::where('parent_idea_id', $parent->id)
            ->where('forked_by', $user->id)
            ->first();

        if ($existingFork !== null) {
            $existingChild = Idea::find($existingFork->child_idea_id);

            if ($existingChild !== null && $existingChild->state === IdeaState::Draft) {
                return $existingChild;
            }

            throw new DomainException($existingChild?->state === IdeaState::Pending
                ? 'Bạn đã có một bản Fork đang chờ duyệt cho bài này.'
                : 'Bạn đã Fork bài này rồi. Mở bản Fork cũ để xem hoặc phát triển tiếp từ nó.');
        }

        $parentFork = IdeaFork::where('child_idea_id', $parent->id)->first();
        $depth = ($parentFork?->depth ?? 0) + 1;

        if ($depth > config('uom.max_fork_depth')) {
            throw new DomainException('Cây Fork đã sâu tối đa '.config('uom.max_fork_depth').' cấp.');
        }

        $sourceRevision = $parent->revisions()->orderByDesc('version')->first()
            ?? $parent->revisions()->create([
                'version' => max(1, $parent->content_version),
                'title' => $parent->title,
                'problem' => $parent->problem,
                'solution' => $parent->solution,
                'audience' => $parent->audience,
            ]);

        $draft = Idea::create([
            'author_id' => $user->id,
            'client_token' => (string) Str::uuid(),
            'title' => $parent->title,
            'slug' => Str::slug((string) $parent->title),
            'problem' => $parent->problem,
            'solution' => $parent->solution,
            'audience' => $parent->audience,
            'state' => IdeaState::Draft,
            'content_hash' => $parent->content_hash,
            'search_text' => $parent->search_text,
        ]);

        $draft->tags()->sync($parent->tags()->pluck('tags.id')->all());

        IdeaFork::create([
            'child_idea_id' => $draft->id,
            'parent_idea_id' => $parent->id,
            'root_idea_id' => $parentFork?->root_idea_id ?? $parent->id,
            'source_revision_id' => $sourceRevision->id,
            'forked_by' => $user->id,
            'depth' => $depth,
            'change_summary' => null,
            'published_at' => null,
        ]);

        return $draft->refresh();
    }
}
