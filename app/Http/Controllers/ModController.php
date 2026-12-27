<?php

namespace App\Http\Controllers;

use App\Actions\Moderation\ApproveIdea;
use App\Actions\Moderation\BanUser;
use App\Actions\Moderation\RejectIdea;
use App\Actions\Moderation\HideComment;
use App\Actions\Moderation\HideIdea;
use App\Actions\Moderation\MarkDuplicate;
use App\Actions\Moderation\ResolveReport;
use App\Actions\Moderation\RestoreIdea;
use App\Actions\Moderation\ToggleCommentsLock;
use App\Actions\Moderation\UnbanUser;
use App\Exceptions\DomainException;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ModController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isStaff() && ! $request->user()->isBanned(), 403);

        return view('mod.index', [
            'reports' => Report::query()
                ->where('status', 'open')
                ->with(['reporter', 'idea.author', 'comment.user', 'comment.idea', 'showcase.author'])
                ->latest('created_at')
                ->limit(50)
                ->get(),
            'pendingIdeas' => Idea::query()->where('state', 'pending')->with('author', 'tags')->oldest('updated_at')->limit(50)->get(),
            'hiddenIdeas' => Idea::query()->where('state', 'hidden')->latest('updated_at')->limit(50)->get(),
            'hiddenShowcases' => \App\Models\Showcase::query()->where('state', 'hidden')->with('author')->latest('updated_at')->limit(50)->get(),
            'bannedUsers' => User::query()->whereNotNull('banned_at')->latest('banned_at')->limit(50)->get(),
        ]);
    }

    public function hideShowcase(Request $request, \App\Models\Showcase $showcase, \App\Actions\Moderation\HideShowcase $action): RedirectResponse
    {
        abort_unless(Gate::allows('moderate', \App\Models\Showcase::class), 403);
        $reason = $this->reason($request);

        try {
            $action($showcase, $request->user(), $reason);
        } catch (DomainException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã ẩn sản phẩm trưng bày.');
    }

    public function restoreShowcase(Request $request, \App\Models\Showcase $showcase, \App\Actions\Moderation\RestoreShowcase $action): RedirectResponse
    {
        abort_unless(Gate::allows('moderate', \App\Models\Showcase::class), 403);
        $reason = $this->reason($request);

        try {
            $action($showcase, $request->user(), $reason);
        } catch (DomainException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã khôi phục sản phẩm trưng bày.');
    }

    public function approveIdea(Request $request, Idea $idea, ApproveIdea $action): RedirectResponse
    {
        abort_unless(Gate::allows('approve', Idea::class), 403);

        try {
            $action($idea, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['approve' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã duyệt bài — bài đã hiện trên Ươm.');
    }

    public function rejectIdea(Request $request, Idea $idea, RejectIdea $action): RedirectResponse
    {
        abort_unless(Gate::allows('approve', Idea::class), 403);

        try {
            $action($idea, $request->user(), (string) $request->input('reason', ''));
        } catch (DomainException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã trả bài về nháp cho tác giả sửa.');
    }

    public function hideIdea(Request $request, Idea $idea, HideIdea $action): RedirectResponse
    {
        abort_unless(Gate::allows('moderate', Idea::class), 403);
        $reason = $this->reason($request);

        try {
            $action($idea, $request->user(), $reason);
        } catch (DomainException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã ẩn bài.');
    }

    public function restoreIdea(Request $request, Idea $idea, RestoreIdea $action): RedirectResponse
    {
        abort_unless(Gate::allows('moderate', Idea::class), 403);
        $reason = $this->reason($request);

        try {
            $action($idea, $request->user(), $reason);
        } catch (DomainException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã khôi phục bài.');
    }

    public function markDuplicate(Request $request, Idea $idea, MarkDuplicate $action): RedirectResponse
    {
        abort_unless(Gate::allows('markDuplicate', Idea::class), 403);

        $data = $request->validate(['duplicate_of_id' => ['required', 'integer', 'exists:ideas,id']]);
        $original = Idea::findOrFail($data['duplicate_of_id']);

        try {
            $action($idea, $request->user(), $original, $this->reason($request));
        } catch (DomainException $e) {
            return back()->withErrors(['duplicate_of_id' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã gắn bài là trùng với bài gốc.');
    }

    public function toggleLock(Request $request, Idea $idea, ToggleCommentsLock $action): RedirectResponse
    {
        abort_unless(Gate::allows('lockComments', Idea::class), 403);

        $action($idea, $request->user(), $this->reason($request) ?: 'Khoá/mở bình luận');

        return back()->with('status', $idea->comments_locked ? 'Đã khoá bình luận.' : 'Đã mở bình luận.');
    }

    public function hideComment(Request $request, Comment $comment, HideComment $action): RedirectResponse
    {
        abort_unless(Gate::allows('moderate', Comment::class), 403);
        $reason = $this->reason($request);

        try {
            $action($comment, $request->user(), $reason);
        } catch (DomainException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã ẩn bình luận.');
    }

    public function banUser(Request $request, User $user, BanUser $action): RedirectResponse
    {
        abort_unless(Gate::allows('ban', [User::class, $user]), 403);
        $reason = $this->reason($request);

        try {
            $action($user, $request->user(), $reason, $request->boolean('purge_votes'));
        } catch (DomainException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã khoá tài khoản.');
    }

    public function unbanUser(Request $request, User $user, UnbanUser $action): RedirectResponse
    {
        abort_unless(Gate::allows('ban', [User::class, $user]), 403);

        $action($user, $request->user(), $this->reason($request) ?: 'Mở khoá tài khoản');

        return back()->with('status', 'Đã mở khoá tài khoản.');
    }

    public function resolveReport(Request $request, Report $report, ResolveReport $action): RedirectResponse
    {
        abort_unless(Gate::allows('handle', $report), 403);
        $status = $request->string('status', 'resolved')->toString() === 'dismissed' ? 'dismissed' : 'resolved';

        $action($report, $request->user(), $status);

        return back()->with('status', 'Đã xử lý báo cáo.');
    }

    private function reason(Request $request): string
    {
        return trim((string) $request->input('reason', ''));
    }
}
