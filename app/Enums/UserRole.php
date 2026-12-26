<?php

namespace App\Enums;

enum UserRole: string
{
    case Member = 'member';
    case Moderator = 'moderator';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Member => 'Thành viên',
            self::Moderator => 'Kiểm duyệt viên',
            self::Admin => 'Quản trị viên',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Member;
    }
}
