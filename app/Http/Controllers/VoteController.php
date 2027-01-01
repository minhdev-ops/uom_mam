<?php

namespace App\Http\Controllers;

use App\Actions\Vote\AddVote;
use App\Actions\Vote\RemoveVote;
use App\Enums\VoteCriterion;
use App\Models\Idea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VoteController extends Controller
{
    public function store(Request $request, Idea $idea, string $criterion, AddVote $add): JsonResponse
    {
        return $this->handle($request, $idea, $criterion, $add, true);
    }

    public function destroy(Request $request, Idea $idea, string $criterion, RemoveVote $remove): JsonResponse
    {
        return $this->handle($request, $idea, $criterion, $remove, false);
    }

    private function handle(Request $request, Idea $idea, string $criterion, callable $action, bool $active): JsonResponse
    {
        $target = VoteCriterion::tryFrom($criterion);
        abort_if($target === null, 404, 'Tiêu chí không hợp lệ.');

        if (Gate::denies('vote', $idea)) {
            $message = match (true) {
                $request->user() !== null && ! $request->user()->hasVerifiedEmail() => 'Bạn cần xác minh email trước khi bỏ phiếu.',
                $request->user() !== null && $request->user()->isBanned() => 'Tài khoản của bạn đang bị khoá nên chưa bỏ phiếu được.',
                $request->user() !== null && $idea->author_id === $request->user()->id => 'Bạn không thể bỏ phiếu cho ý tưởng của chính mình.',
                default => 'Bạn không thể bình chọn bài này.',
            };

            return response()->json(['message' => $message], 403);
        }

        $result = $action($idea, $request->user(), $target);

        return response()->json([
            'criterion' => $target->value,
            'count' => $result['count'],
            'active' => $active,
        ]);
    }
}
