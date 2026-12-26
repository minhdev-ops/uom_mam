<?php

namespace App\Services;

use App\Models\Idea;
use App\Models\IdeaFork;
use Illuminate\Support\Collection;

class ForkTreeService
{
    /** @return Collection<int, Idea> tổ tiên từ gần tới xa (không gồm chính nó). */
    public function ancestors(Idea $idea): Collection
    {
        $ancestors = collect();
        $cursor = $idea;
        $guard = 0;

        while ($guard++ < 12) {
            $fork = IdeaFork::where('child_idea_id', $cursor->id)->first();
            if ($fork === null) {
                break;
            }
            $parent = Idea::find($fork->parent_idea_id);
            if ($parent === null) {
                break;
            }
            $ancestors->push($parent);
            $cursor = $parent;
        }

        return $ancestors;
    }

    /** @return Collection<int, Idea> toàn bộ cây con tính từ idea gốc (gồm chính nó), tối đa max_tree_nodes. */
    public function subtree(Idea $root): Collection
    {
        $limit = config('uom.max_tree_nodes');
        $all = collect([$root]);
        $frontier = collect([$root->id]);
        $maxDepth = 12;

        for ($depth = 0; $depth < $maxDepth && $frontier->isNotEmpty(); $depth++) {
            $children = IdeaFork::query()
                ->whereIn('parent_idea_id', $frontier->all())
                ->get();

            if ($children->isEmpty()) {
                break;
            }

            $childIdeas = Idea::query()
                ->whereIn('id', $children->pluck('child_idea_id'))
                ->whereIn('state', ['published', 'hidden', 'deleted'])
                ->get()
                ->keyBy('id');

            foreach ($children as $fork) {
                if ($childIdeas->has($fork->child_idea_id)) {
                    $all->push($childIdeas->get($fork->child_idea_id));
                }
            }

            $frontier = collect($children->pluck('child_idea_id'));
            if ($all->count() >= $limit) {
                break;
            }
        }

        return $all->take($limit);
    }

    public function rootOf(Idea $idea): Idea
    {
        $fork = IdeaFork::where('child_idea_id', $idea->id)->first();
        if ($fork === null) {
            return $idea;
        }
        return Idea::find($fork->root_idea_id) ?? $idea;
    }
}
