<?php

namespace App\Http\Controllers;

use App\Enums\IdeaState;
use App\Enums\ProgressStatus;
use App\Models\Idea;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedController extends Controller
{
    public function index(Request $request): View
    {
        $sort = $request->string('sort', 'newest')->toString();
        $tagSlugs = collect(explode(',', $request->string('tags')->toString()))
            ->map(fn (string $s) => trim($s))
            ->filter()
            ->take(3)
            ->values();
        $status = $request->string('status')->toString();
        $q = trim($request->string('q')->toString());
        if (mb_strlen($q) > 80) {
            $q = mb_substr($q, 0, 80);
        }

        $query = Idea::query()
            ->visibleInFeed()
            ->with(['author', 'tags'])
            ->withCount('visibleRootComments as root_comments_count');

        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], \Illuminate\Support\Str::ascii(mb_strtolower($q))).'%';
            $query->whereRaw('search_text ILIKE ?', [$like]);
        }

        if ($tagSlugs->isNotEmpty()) {
            $query->whereHas('tags', fn ($q) => $q->whereIn('slug', $tagSlugs->all()));
        }

        if (ProgressStatus::tryFrom($status) !== null) {
            $query->where('progress_status', $status);
        } else {
            $status = '';
        }

        match ($sort) {
            'pay' => $query->orderByDesc('pay_count')->orderByDesc('published_at')->orderByDesc('id'),
            'hot' => $query->where('hot_score', '>', 0)->orderByDesc('hot_score')->orderByDesc('published_at')->orderByDesc('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        if ($sort === 'pay' && ! $request->boolean('all_time')) {
            $query->where('published_at', '>=', now()->subDays(config('uom.pay_tab_days')));
        }

        $ideas = $query->cursorPaginate(config('uom.feed_per_page'))->withQueryString();

        if ($sort === 'hot' && $ideas->count() < 20) {
            $fillIds = $ideas->pluck('id')->all();
            $filler = Idea::query()
                ->visibleInFeed()
                ->with(['author', 'tags'])
                ->withCount('rootComments')
                ->when($fillIds !== [], fn ($q) => $q->whereNotIn('id', $fillIds))
                ->orderByDesc('published_at')
                ->limit(20 - $ideas->count())
                ->get();

            if ($filler->isNotEmpty()) {
                $merged = collect($ideas->items())->concat($filler)->take(20);
                $ideas->setCollection($merged);
            }
        }

        return view('feed.index', [
            'ideas' => $ideas,
            'sort' => $sort,
            'tagSlugs' => $tagSlugs,
            'status' => $status,
            'q' => $q,
            'allTags' => Tag::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
