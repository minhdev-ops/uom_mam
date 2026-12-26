<?php

namespace App\Enums;

enum IdeaState: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Hidden = 'hidden';
    case Deleted = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Published => 'Đã xuất bản',
            self::Hidden => 'Đang ẩn',
            self::Deleted => 'Đã xoá',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Published => 'success',
            self::Hidden => 'warning',
            self::Deleted => 'danger',
        };
    }
}
