<?php

namespace App\Http\Controllers;

use App\Actions\Idea\ChangeProgress;
use App\Actions\Idea\DeleteIdea;
use App\Actions\Idea\PublishIdea;
use App\Actions\Idea\SaveIdeaContent;
use App\Enums\IdeaState;
use App\Enums\ProgressStatus;
use App\Exceptions\DomainException;
use App\Exceptions\LockConflictException;
use App\Models\Idea;
use App\Models\IdeaFork;
use App\Models\Tag;
use App\Services\ForkTreeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class IdeaController extends Controller
{
    public function __construct(private readonly ForkTreeService $tree) {}

    public function show(Request $request, string $ideaSlug): View|RedirectResponse
    {
        $idea = $this->resolveBySlug($ideaSlug);

        $canView = $idea->state === IdeaState::Published
            || ($request->user() !== null && ($request->user()->id === $idea->author_id || $request->user()->isStaff()));

        abort_unless($canView, 404);

        $segments = explode('-', $ideaSlug, 2);
        $slug = $segments[1] ?? '';

        if ($idea->state === IdeaState::Published && $slug !== (string) $idea->slug) {
            return redirect()->route('ideas.show', $idea->public_id.'-'.$idea->slug, 301);
        }

        $hasPublishedFork = IdeaFork::where('parent_idea_id', $idea->id)->whereNotNull('published_at')->exists();
        if ($idea->state === IdeaState::Deleted && $hasPublishedFork) {
            return view('ideas.deleted', compact('idea'));
        }

        $typeFilter = $request->string('type', 'all')->toString();
        if (! in_array($typeFilter, ['all', 'suggestion', 'flaw'], true)) {
            $typeFilter = 'all';
        }

        $comments = $idea->rootComments()
            ->visible()
            ->when($typeFilter !== 'all', fn ($q) => $q->where('type', $typeFilter))
            ->with(['user', 'replies' => fn ($q) => $q->visible()->with('user')->orderBy('created_at')])
            ->orderBy('created_at')
            ->cursorPaginate(20);

        $fork = IdeaFork::with(['parent.author', 'sourceRevision'])->where('child_idea_id', $idea->id)->first();

        $parentUpdated = $fork !== null
            && $fork->sourceRevision !== null
            && $fork->parent !== null
            && (int) $fork->sourceRevision->version < (int) $fork->parent->content_version;

        $userVotes = $request->user() === null
            ? []
            : $idea->votes()->where('user_id', $request->user()->id)->get()->map(fn ($v) => $v->criterion->value)->all();

        return view('ideas.show', [
            'idea' => $idea->load(['author', 'tags', 'duplicateOf']),
            'comments' => $comments,
            'typeFilter' => $typeFilter,
            'ancestors' => $this->tree->ancestors($idea),
            'fork' => $fork,
            'parentUpdated' => $parentUpdated,
            'userVotes' => $userVotes,
            'directForks' => IdeaFork::where('parent_idea_id', $idea->id)
                ->whereNotNull('published_at')
                ->with('child.author')
                ->latest('published_at')
                ->limit(10)
                ->get(),
        ]);
    }

    public function tree(Request $request, string $ideaSlug): View
    {
        $idea = $this->resolveBySlug($ideaSlug);
        abort_unless($idea->state === IdeaState::Published || $request->user()?->isStaff(), 404);

        $root = $this->tree->rootOf($idea);

        return view('ideas.tree', [
            'idea' => $idea,
            'root' => $root,
            'nodes' => $this->tree->subtree($root),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()?->canWrite(), 403);

        $draftCount = $request->user()->ideas()
            ->where('state', IdeaState::Draft)
            ->whereDoesntHave('fork')
            ->count();

        if ($draftCount >= config('uom.max_drafts')) {
            abort(403, 'Bạn đã có tối đa 20 bản nháp. Hãy xuất bản hoặc xoá bớt trước khi tạo mới.');
        }

        return view('ideas.compose', [
            'idea' => new Idea([
                'client_token' => (string) Str::uuid(),
                'lock_version' => 0,
                'progress_status' => ProgressStatus::SeekingFeedback,
            ]),
            'tags' => Tag::where('is_active', true)->orderBy('name')->get(),
            'isNew' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canWrite(), 403);

        $data = $request->validate([
            'client_token' => ['required', 'uuid'],
            'title' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $idea = Idea::firstOrCreate(
                ['author_id' => $request->user()->id, 'client_token' => $data['client_token']],
                [
                    'state' => IdeaState::Draft,
                    'progress_status' => ProgressStatus::SeekingFeedback,
                    'title' => isset($data['title']) && trim($data['title']) !== '' ? trim($data['title']) : null,
                ]
            );
        } catch (Throwable) {
            $idea = Idea::where('author_id', $request->user()->id)
                ->where('client_token', $data['client_token'])
                ->firstOrFail();
        }

        return redirect()->route('ideas.edit', $idea)->with('status', 'Đã tạo bản nháp. Viết tiếp nội dung nhé!');
    }

    public function edit(Request $request, Idea $idea): View|RedirectResponse
    {
        abort_unless(Gate::allows('update', $idea), 403);

        if ($idea->fork !== null) {
            return redirect()->route('forks.edit', $idea);
        }

        return view('ideas.compose', [
            'idea' => $idea->load('tags'),
            'tags' => Tag::where('is_active', true)->orderBy('name')->get(),
            'isNew' => false,
            'rejectReason' => $idea->state === IdeaState::Draft
                ? \App\Models\ModerationLog::query()
                    ->where('target_type', 'idea')
                    ->where('target_id', $idea->id)
                    ->where('action', 'idea.reject')
                    ->latest('created_at')
                    ->value('reason')
                : null,
        ]);
    }

    public function update(Request $request, Idea $idea, SaveIdeaContent $save): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        abort_unless(Gate::allows('update', $idea), 403);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:100'],
            'problem' => ['nullable', 'string', 'max:1000'],
            'solution' => ['nullable', 'string', 'max:2000'],
            'audience' => ['nullable', 'string', 'max:500'],
            'product_url' => ['nullable', 'url', 'max:500', 'starts_with:https://'],
            'tag_ids' => ['nullable', 'array', 'max:3'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'lock_version' => ['required', 'integer', 'min:0'],
            'autosave' => ['nullable', 'boolean'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        try {
            $save($idea, $request->user(), $data, (int) $data['lock_version']);
        } catch (LockConflictException $e) {
            if ($request->boolean('autosave')) {
                return response()->json(['conflict' => true, 'lock_version' => $e->currentLockVersion], 409);
            }

            return back()->withInput()->withErrors([
                'lock_version' => 'Dữ liệu vừa bị thay đổi ở nơi khác. Tải bản mới hoặc ghi đè.',
            ]);
        } catch (DomainException $e) {
            if ($request->boolean('autosave')) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->withErrors(['content' => $e->getMessage()]);
        }

        if ($request->boolean('autosave')) {
            return response()->json(['saved_at' => now()->toIso8601String(), 'lock_version' => $idea->refresh()->lock_version]);
        }

        if ($idea->fork()->exists()) {
            return redirect()->route('forks.edit', $idea)->with('status', 'Đã lưu nội dung bản Fork.');
        }

        return redirect()->route('ideas.edit', $idea)->with('status', 'Đã lưu nội dung.');
    }

    public function publish(Request $request, Idea $idea, PublishIdea $publish): RedirectResponse
    {
        abort_unless(Gate::allows('publish', $idea), 403);

        if ($idea->fork()->exists()) {
            return redirect()->route('forks.edit', $idea)->withErrors([
                'change_summary' => 'Bản Fork cần ghi rõ “Tôi thay đổi gì” ở trang Fork trước khi xuất bản.',
            ]);
        }

        try {
            $result = $publish($idea, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['publish' => $e->getMessage()])->withInput();
        }

        if ($result['duplicate_of'] !== null) {
            return redirect()->route('ideas.show', $result['duplicate_of']->public_id.'-'.$result['duplicate_of']->slug)
                ->with('status', 'Bạn đã đăng ý tưởng này rồi — đây là bài cũ của bạn.');
        }

        $published = $result['idea'];

        return redirect()->route('ideas.show', $published->public_id.'-'.$published->slug)
            ->with('status', '📨 Đã gửi bài cho kiểm duyệt viên duyệt. Bài sẽ hiện trên Ươm sau khi được duyệt.');
    }

    public function progress(Request $request, Idea $idea, ChangeProgress $change): RedirectResponse
    {
        abort_unless(
            $request->user()->id === $idea->author_id && $request->user()->canWrite(),
            403
        );

        $data = $request->validate([
            'progress_status' => ['required', 'string'],
            'product_url' => ['nullable', 'url', 'max:500', 'starts_with:https://'],
        ]);

        $target = ProgressStatus::tryFrom($data['progress_status']);
        if ($target === null) {
            return back()->withErrors(['progress_status' => 'Trạng thái tiến độ không hợp lệ.']);
        }

        try {
            $change($idea, $request->user(), $target, $data['product_url'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['progress_status' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã cập nhật tiến độ: '.$target->label());
    }

    public function destroy(Request $request, Idea $idea, DeleteIdea $delete): RedirectResponse
    {
        abort_unless(Gate::allows('delete', $idea), 403);

        try {
            $delete($idea, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['delete' => $e->getMessage()]);
        }

        return redirect()->route('feed')->with('status', 'Đã gỡ bài. Cây Fork vẫn được giữ nguyên.');
    }

    private function resolveBySlug(string $ideaSlug): Idea
    {
        $publicId = Str::before($ideaSlug, '-');
        $idea = Idea::where('public_id', $publicId)->first();

        abort_if($idea === null, 404);

        return $idea;
    }
}
