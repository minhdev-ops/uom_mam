<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Models\Report;
use App\Models\User;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    public function store(Request $request, ModerationService $moderation): RedirectResponse
    {
        abort_unless(Gate::allows('create', Report::class), 403);

        $data = $request->validate([
            'idea_id' => ['nullable', 'integer', 'exists:ideas,id'],
            'comment_id' => ['nullable', 'integer', 'exists:comments,id'],
            'showcase_id' => ['nullable', 'integer', 'exists:showcases,id'],
            'reason' => ['required', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Chọn lý do báo cáo.',
        ]);

        try {
            $moderation->report($request->user(), $data);
        } catch (DomainException $e) {
            return back()->withErrors(['report' => $e->getMessage()]);
        }

        return back()->with('status', 'Cảm ơn bạn! Báo cáo đã được gửi tới kiểm duyệt viên.');
    }
}
