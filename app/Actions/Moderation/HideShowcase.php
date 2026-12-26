<?php

namespace App\Actions\Moderation;

use App\Exceptions\DomainException;
use App\Models\Showcase;
use App\Models\User;

class HideShowcase
{
    public function __construct(private readonly LogModeration $log) {}

    public function __invoke(Showcase $showcase, User $actor, string $reason): Showcase
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new DomainException('Nhập lý do ẩn sản phẩm (ít nhất 5 ký tự).');
        }

        $showcase->update(['state' => 'hidden']);
        ($this->log)($actor, 'showcase.hide', 'showcase', $showcase->id, $reason);

        return $showcase->refresh();
    }
}
