<?php

use App\Services\HotScoreService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('uom:recompute-hot', function (HotScoreService $hot) {
    $count = $hot->recompute();
    $this->info("Đã tính lại hot_score cho {$count} ý tưởng.");
})->purpose('Tính lại hot_score cho các ý tưởng đã xuất bản');

Schedule::command('uom:recompute-hot')->everyTenMinutes()->withoutOverlapping();
Schedule::command('uom:recount-votes')->hourly()->withoutOverlapping();
