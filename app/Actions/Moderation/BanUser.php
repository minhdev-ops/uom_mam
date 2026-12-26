<?php

namespace App\Actions\Moderation;

use App\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BanUser
{
    public function __construct(private readonly LogModeration $log) {}

    /** BR-5.4: khi khoá tài khoản spam, Moderator chọn "hủy phiếu" → xoá phiếu và đếm lại. */
    public function __invoke(User $target, User $actor, string $reason, bool $purgeVotes = false): User
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new DomainException('Nhập lý do khoá tài khoản (ít nhất 5 ký tự).');
        }

        if ($target->id === $actor->id) {
            throw new DomainException('Không thể tự khoá chính mình.');
        }

        if ($target->isAdmin() && ! $actor->isAdmin()) {
            throw new DomainException('Không thể khoá tài khoản quản trị viên.');
        }

        DB::transaction(function () use ($target, $actor, $reason, $purgeVotes) {
            $target->forceFill(['banned_at' => now()])->save();

            if ($purgeVotes) {
                $affected = DB::table('votes')->where('user_id', $target->id)->pluck('idea_id')->unique();
                DB::table('votes')->where('user_id', $target->id)->delete();
                foreach ($affected as $ideaId) {
                    $this->recount($ideaId);
                }
            }

            ($this->log)($actor, 'user.ban', 'user', $target->id, $reason.($purgeVotes ? ' (đã huỷ phiếu)' : ''));
        });

        return $target->refresh();
    }

    private function recount(int $ideaId): void
    {
        $counts = DB::table('votes')
            ->where('idea_id', $ideaId)
            ->selectRaw("count(*) filter (where criterion = 'need') AS need_count")
            ->selectRaw("count(*) filter (where criterion = 'feasible') AS feasible_count")
            ->selectRaw("count(*) filter (where criterion = 'pay') AS pay_count")
            ->first();

        DB::table('ideas')->where('id', $ideaId)->update([
            'need_count' => (int) ($counts->need_count ?? 0),
            'feasible_count' => (int) ($counts->feasible_count ?? 0),
            'pay_count' => (int) ($counts->pay_count ?? 0),
        ]);
    }
}
