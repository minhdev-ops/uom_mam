<?php

namespace App\Actions\Moderation;

use App\Models\Report;
use App\Models\User;

class ResolveReport
{
    public function __construct(private readonly LogModeration $log) {}

    public function __invoke(Report $report, User $actor, string $status = 'resolved'): Report
    {
        $report->update([
            'status' => $status,
            'handled_by' => $actor->id,
        ]);

        ($this->log)($actor, 'report.'.$status, 'report', $report->id, null);

        return $report->refresh();
    }
}
