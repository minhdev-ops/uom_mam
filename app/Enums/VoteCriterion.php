<?php

namespace App\Enums;

enum VoteCriterion: string
{
    case Need = 'need';
    case Feasible = 'feasible';
    case Pay = 'pay';

    public function label(): string
    {
        return match ($this) {
            self::Need => 'Nhu cầu cao',
            self::Feasible => 'Khả thi',
            self::Pay => 'Sẵn sàng trả tiền',
        };
    }

    public function question(): string
    {
        return match ($this) {
            self::Need => 'Bạn hoặc người quen đang gặp vấn đề này?',
            self::Feasible => 'Làm được với nguồn lực hợp lý?',
            self::Pay => 'Bạn sẽ trả tiền nếu có sản phẩm?',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Need => '🙋',
            self::Feasible => '🛠️',
            self::Pay => '💳',
        };
    }

    public function counterColumn(): string
    {
        return $this->value . '_count';
    }
}
