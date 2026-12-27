<?php

namespace App\Filament\Widgets;

use App\Enums\IdeaState;
use App\Models\Idea;
use App\Models\Report;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ModerationStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Chờ duyệt', Idea::where('state', IdeaState::Pending)->count())->color('warning'),
            Stat::make('Ý tưởng đã xuất bản', Idea::where('state', IdeaState::Published)->count())->color('success'),
            Stat::make('Đang ẩn', Idea::where('state', IdeaState::Hidden)->count())->color('warning'),
            Stat::make('Báo cáo chờ xử lý', Report::where('status', 'open')->count())->color('danger'),
            Stat::make('Tài khoản bị khoá', User::whereNotNull('banned_at')->count())->color('gray'),
        ];
    }
}
