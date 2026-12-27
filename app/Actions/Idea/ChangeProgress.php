<?php

namespace App\Actions\Idea;

use App\Enums\IdeaState;
use App\Enums\ProgressStatus;
use App\Exceptions\DomainException;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChangeProgress
{
    /** BR-1.5/1.6: chỉ chủ bài (hoặc Moderator khi lùi từ shipped); shipped bắt buộc có product_url. */
    public function __invoke(Idea $idea, User $user, ProgressStatus $target, ?string $productUrl = null): Idea
    {
        if (! $user->canWrite()) {
            throw new DomainException('Tài khoản của bạn đang bị khoá hoặc chưa xác minh email.');
        }

        $isOwner = $idea->author_id === $user->id;
        $isStaff = $user->isStaff();

        if (! $isOwner && ! ($isStaff && $idea->progress_status === ProgressStatus::Shipped)) {
            throw new DomainException('Chỉ chủ bài mới được đổi tiến độ.');
        }

        if ($idea->state === IdeaState::Deleted) {
            throw new DomainException('Bài đã xoá.');
        }

        if (! $idea->progress_status->canMoveTo($target, $isStaff)) {
            throw new DomainException('Không thể lùi từ "Đã ra sản phẩm" mà không có kiểm duyệt viên.');
        }

        $url = $productUrl !== null ? trim($productUrl) : $idea->product_url;

        if ($target === ProgressStatus::Shipped) {
            if ($url === null || $url === '' || ! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with($url, 'https://')) {
                throw new DomainException('Cần link sản phẩm bắt đầu bằng https:// khi chuyển sang "Đã ra sản phẩm".');
            }
            if (mb_strlen($url) > 500) {
                throw new DomainException('Link sản phẩm tối đa 500 ký tự.');
            }
        }

        DB::table('ideas')->where('id', $idea->id)->update([
            'progress_status' => $target->value,
            'product_url' => $url,
            'updated_at' => now(),
        ]);

        return $idea->refresh();
    }
}
