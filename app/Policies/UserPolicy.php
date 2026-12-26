<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isStaff() || $user->id === $target->id;
    }

    public function update(User $user, User $target): bool
    {
        return $user->id === $target->id || $user->isAdmin();
    }

    public function ban(User $user, ?User $target = null): bool
    {
        if (! $user->isStaff() || $user->isBanned()) {
            return false;
        }

        if ($target === null) {
            return true;
        }

        if ($target->id === $user->id) {
            return false;
        }

        return ! ($target->isAdmin() && ! $user->isAdmin());
    }

    public function manageTags(User $user): bool
    {
        return $user->isAdmin();
    }

    /** BR-A1: chỉ Admin bổ nhiệm Moderator, không tự hạ quyền cao nhất của mình. */
    public function assignRole(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->id !== $target->id;
    }

    public function changeRole(User $user, User $target, UserRole $role): bool
    {
        if (! $this->assignRole($user, $target)) {
            return false;
        }

        return ! ($target->isAdmin() && $role !== UserRole::Admin && $this->activeAdminCount() <= 1);
    }

    private function activeAdminCount(): int
    {
        return User::query()
            ->where('role', UserRole::Admin)
            ->whereNull('banned_at')
            ->count();
    }
}
