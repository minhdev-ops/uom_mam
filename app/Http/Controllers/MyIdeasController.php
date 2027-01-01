<?php

namespace App\Http\Controllers;

use App\Enums\IdeaState;
use App\Models\Idea;
use App\Models\ModerationLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyIdeasController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $ideas = Idea::query()
            ->where('author_id', $user->id)
            ->whereIn('state', [IdeaState::Draft, IdeaState::Pending, IdeaState::Published, IdeaState::Hidden])
            ->whereNull('duplicate_of_id')
            ->with(['tags', 'fork.parent'])
            ->orderByRaw("CASE state WHEN 'draft' THEN 0 WHEN 'pending' THEN 1 WHEN 'published' THEN 2 ELSE 3 END")
            ->orderByDesc('updated_at')
            ->get();

        $rejectReasons = ModerationLog::query()
            ->where('target_type', 'idea')
            ->where('action', 'idea.reject')
            ->whereIn('target_id', $ideas->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->unique('target_id')
            ->pluck('reason', 'target_id');

        $counts = $ideas->countBy(fn (Idea $idea) => $idea->state->value);

        return view('ideas.mine', [
            'ideas' => $ideas,
            'rejectReasons' => $rejectReasons,
            'counts' => $counts,
        ]);
    }
}
