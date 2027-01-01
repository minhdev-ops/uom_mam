<?php

namespace App\Services;

use App\Enums\IdeaState;
use App\Models\Idea;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DuplicateDetector
{
    /**
     * BR-1.5 / chống trùng: tối đa 5 bài gần giống của người khác.
     *
     * @return Collection<int, Idea>
     */
    public function similar(Idea $idea, ?int $excludeId = null): Collection
    {
        $searchText = $this->searchTextFor($idea);

        if (trim($searchText) === '') {
            return collect();
        }

        return Idea::query()
            ->published()
            ->whereNull('duplicate_of_id')
            ->where('author_id', '!=', $idea->author_id)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->selectRaw('ideas.*, similarity(search_text, ?) AS similarity_score', [$searchText])
            ->whereRaw('similarity(search_text, ?) >= ?', [$searchText, config('uom.similarity_threshold')])
            ->orderByDesc('similarity_score')
            ->limit(5)
            ->get();
    }

    public function forkSimilarity(Idea $child, Idea $parent): float
    {
        $row = DB::selectOne(
            'SELECT similarity(?, ?) AS s',
            [$this->searchTextFor($child), $this->searchTextFor($parent)]
        );

        return (float) ($row->s ?? 0);
    }

    public function searchTextFor(Idea $idea): string
    {
        if (is_string($idea->search_text) && trim($idea->search_text) !== '') {
            return $idea->search_text;
        }

        return app(ContentNormalizer::class)->normalize([
            'title' => (string) $idea->title,
            'problem' => (string) $idea->problem,
            'solution' => (string) $idea->solution,
            'audience' => (string) $idea->audience,
        ])['search_text'];
    }

    public function sameAuthorRepost(Idea $idea): ?Idea
    {
        if ($idea->content_hash === null) {
            return null;
        }

        return Idea::query()
            ->where('author_id', $idea->author_id)
            ->where('content_hash', $idea->content_hash)
            ->where('state', IdeaState::Published)
            ->where('id', '!=', $idea->id)
            ->first();
    }
}
