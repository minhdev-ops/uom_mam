<?php

namespace App\Http\Controllers;

use App\Actions\Comment\CreateComment;
use App\Actions\Comment\DeleteComment;
use App\Actions\Comment\ResolveComment;
use App\Actions\Comment\UpdateComment;
use App\Exceptions\DomainException;
use App\Models\Comment;
use App\Models\Idea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(Request $request, Idea $idea, CreateComment $create): RedirectResponse
    {
        abort_unless(Gate::allows('comment', $idea), 403);

        $request->merge(['body' => trim((string) $request->input('body'))]);
        $data = $request->validate([
            'body' => ['required', 'string', 'min:10', 'max:2000'],
            'type' => ['nullable', 'string', 'in:suggestion,flaw'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
            'client_token' => ['nullable', 'uuid'],
        ], [
            'body.required' => 'Viết nội dung bình luận trước khi gửi.',
            'body.min' => 'Bình luận phải từ 10 ký tự trở lên.',
            'body.max' => 'Bình luận tối đa 2.000 ký tự.',
        ]);

        try {
            $create($idea, $request->user(), $data);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã gửi bình luận.');
    }

    public function update(Request $request, Comment $comment, UpdateComment $update): RedirectResponse
    {
        abort_unless(Gate::allows('update', $comment), 403);

        $request->merge(['body' => trim((string) $request->input('body'))]);
        $data = $request->validate([
            'body' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $update($comment, $request->user(), $data['body']);

        return back()->with('status', 'Đã sửa bình luận.');
    }

    public function destroy(Request $request, Comment $comment, DeleteComment $delete): RedirectResponse
    {
        abort_unless(Gate::allows('delete', $comment), 403);

        $delete($comment, $request->user());

        return back()->with('status', 'Đã xoá bình luận.');
    }

    public function resolve(Request $request, Comment $comment, ResolveComment $resolve): RedirectResponse
    {
        abort_unless(Gate::allows('resolve', $comment), 403);

        $resolve($comment, $request->user());

        return back()->with('status', 'Đã cập nhật trạng thái lỗ hổng.');
    }
}
