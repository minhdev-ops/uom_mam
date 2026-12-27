<?php

namespace App\Http\Controllers;

use App\Actions\Fork\CreateForkDraft;
use App\Actions\Fork\PublishFork;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Services\DuplicateDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ForkController extends Controller
{
    public function store(Request $request, Idea $idea, CreateForkDraft $create): RedirectResponse
    {
        abort_unless(Gate::allows('fork', $idea), 403);

        try {
            $draft = $create($idea, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['fork' => $e->getMessage()]);
        }

        return redirect()->route('forks.edit', $draft)
            ->with('status', '🌱 Đã tạo nháp Fork. Sửa nội dung rồi ghi rõ bạn thay đổi gì nhé.');
    }

    public function edit(Request $request, Idea $idea): View
    {
        $fork = $idea->fork;
        abort_if($fork === null, 404);
        abort_unless($fork->forked_by === $request->user()->id && $idea->state->value === 'draft', 403);

        return view('ideas.fork', [
            'idea' => $idea->load(['tags', 'fork.parent.author']),
            'parent' => $fork->parent,
            'similarity' => app(DuplicateDetector::class)->forkSimilarity($idea, $fork->parent),
        ]);
    }

    public function publish(Request $request, Idea $idea, PublishFork $publish): RedirectResponse
    {
        $fork = $idea->fork;
        abort_if($fork === null, 404);
        abort_unless($fork->forked_by === $request->user()->id, 403);

        $data = $request->validate([
            'change_summary' => ['required', 'string', 'min:30', 'max:300'],
        ], [
            'change_summary.required' => 'Ghi rõ "Tôi thay đổi gì" trước khi xuất bản.',
            'change_summary.min' => 'Mục "Tôi thay đổi gì" phải từ 30 ký tự trở lên.',
            'change_summary.max' => 'Mục "Tôi thay đổi gì" tối đa 300 ký tự.',
        ]);

        try {
            $published = $publish($idea, $request->user(), $data['change_summary']);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['change_summary' => $e->getMessage()]);
        }

        return redirect()->route('ideas.show', $published->public_id.'-'.$published->slug)
            ->with('status', '📨 Bản Fork đã gửi kiểm duyệt. Cây phát triển sẽ cập nhật khi bài được duyệt.');
    }
}
