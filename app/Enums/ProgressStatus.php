<?php

namespace App\Enums;

enum ProgressStatus: string
{
    case SeekingFeedback = 'seeking_feedback';
    case Claimed = 'claimed';
    case Shipped = 'shipped';

    public function label(): string
    {
        return match ($this) {
            self::SeekingFeedback => 'Đang xin góp ý',
            self::Claimed => 'Đã có người nhận làm',
            self::Shipped => 'Đã ra sản phẩm',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::SeekingFeedback => '🌱',
            self::Claimed => '🚧',
            self::Shipped => '🎉',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SeekingFeedback => 'sky',
            self::Claimed => 'amber',
            self::Shipped => 'emerald',
        };
    }

    /** BR-1.6: tiến thì tự do, lùi từ shipped cần Moderator. */
    public function canMoveTo(self $target, bool $isStaff): bool
    {
        if ($target === $this) {
            return false;
        }

        if ($this === self::Shipped) {
            return $isStaff;
        }

        return true;
    }

    /** @return list<self> */
    public function allowedTargets(bool $isStaff): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $target) => $this->canMoveTo($target, $isStaff)
        ));
    }
}
