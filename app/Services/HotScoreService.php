<?php

namespace App\Services;

use App\Models\Idea;
use Illuminate\Support\Facades\DB;

class HotScoreService
{
    /**
     * hot_score = 3*C + 1*V + 4*F trong 72h gần nhất; mỗi người tính 1 lần mỗi loại; không tính tác giả.
     */
    public function recompute(): int
    {
        $since = now()->subHours(config('uom.hot_window_hours'));

        $rows = DB::select(
            "WITH recent_comments AS (
                SELECT c.idea_id, count(DISTINCT c.user_id) AS c_count
                FROM comments c
                JOIN ideas i ON i.id = c.idea_id
                WHERE c.created_at >= ? AND c.hidden_at IS NULL AND c.deleted_at IS NULL
                  AND c.user_id <> i.author_id
                GROUP BY c.idea_id
            ), recent_votes AS (
                SELECT v.idea_id, count(DISTINCT v.user_id) AS v_count
                FROM votes v
                JOIN ideas i ON i.id = v.idea_id
                WHERE v.created_at >= ? AND v.user_id <> i.author_id
                GROUP BY v.idea_id
            ), recent_forks AS (
                SELECT f.parent_idea_id AS idea_id, count(DISTINCT f.forked_by) AS f_count
                FROM idea_forks f
                JOIN ideas child ON child.id = f.child_idea_id AND child.state = 'published'
                WHERE f.published_at >= ? AND f.forked_by <> (
                    SELECT author_id FROM ideas WHERE id = f.parent_idea_id
                )
                GROUP BY f.parent_idea_id
            )
            UPDATE ideas i
            SET hot_score = COALESCE(3 * rc.c_count, 0) + COALESCE(rv.v_count, 0) + COALESCE(4 * rf.f_count, 0)
            FROM ideas i2
            LEFT JOIN recent_comments rc ON rc.idea_id = i2.id
            LEFT JOIN recent_votes rv ON rv.idea_id = i2.id
            LEFT JOIN recent_forks rf ON rf.idea_id = i2.id
            WHERE i.id = i2.id AND i.state = 'published'",
            [$since, $since, $since]
        );

        return count($rows);
    }

    public function recomputeFor(Idea $idea): int
    {
        $since = now()->subHours(config('uom.hot_window_hours'));

        $c = (int) DB::table('comments')
            ->where('idea_id', $idea->id)
            ->where('created_at', '>=', $since)
            ->whereNull('hidden_at')
            ->whereNull('deleted_at')
            ->where('user_id', '!=', $idea->author_id)
            ->distinct()
            ->count('user_id');

        $v = (int) DB::table('votes')
            ->where('idea_id', $idea->id)
            ->where('created_at', '>=', $since)
            ->where('user_id', '!=', $idea->author_id)
            ->distinct()
            ->count('user_id');

        $f = (int) DB::table('idea_forks')
            ->where('parent_idea_id', $idea->id)
            ->where('published_at', '>=', $since)
            ->where('forked_by', '!=', $idea->author_id)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('ideas')->whereColumn('ideas.id', 'idea_forks.child_idea_id')->where('ideas.state', 'published'))
            ->distinct()
            ->count('forked_by');

        $score = 3 * $c + $v + 4 * $f;
        DB::table('ideas')->where('id', $idea->id)->update(['hot_score' => $score]);

        return $score;
    }
}
