<?php

namespace App\Enums;

enum IdeaState: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Published = 'published';
    case Hidden = 'hidden';
    case Deleted = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Pending => 'Chờ duyệt',
            self::Published => 'Đã xuất bản',
            self::Hidden => 'Đang ẩn',
            self::Deleted => 'Đã xoá',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Pending => 'warning',
            self::Published => 'success',
            self::Hidden => 'warning',
            self::Deleted => 'danger',
        };
    }
}
