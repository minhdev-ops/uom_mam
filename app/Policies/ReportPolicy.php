<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function create(User $user): bool
    {
        return $user->canWrite();
    }

    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function handle(User $user, Report $report): bool
    {
        return $user->isStaff() && ! $user->isBanned();
    }

    public function view(User $user, Report $report): bool
    {
        return $user->isStaff() || $report->reporter_id === $user->id;
    }
}
