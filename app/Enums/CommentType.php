<?php

namespace App\Enums;

enum CommentType: string
{
    case Suggestion = 'suggestion';
    case Flaw = 'flaw';

    public function label(): string
    {
        return match ($this) {
            self::Suggestion => 'Góp ý tính năng',
            self::Flaw => 'Chỉ ra lỗ hổng',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Suggestion => '💡',
            self::Flaw => '🕳️',
        };
    }
}
