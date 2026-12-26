<?php

namespace App\Filament\Resources\Reports;

use App\Actions\Moderation\ResolveReport;
use App\Filament\Resources\Reports\Pages\ListReports;
use App\Models\Report;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationLabel = 'Báo cáo';

    protected static ?string $modelLabel = 'báo cáo';

    protected static ?string $pluralModelLabel = 'Báo cáo';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('target')->label('Đích')
                    ->state(fn (Report $record) => $record->idea?->title ?? ($record->comment ? 'Bình luận: '.str($record->comment->body)->limit(40) : '—'))
                    ->searchable(query: fn ($q, string $search) => $q->whereHas('idea', fn ($i) => $i->where('title', 'ilike', "%{$search}%"))),
                TextColumn::make('reason')->label('Lý do')->badge(),
                TextColumn::make('note')->label('Ghi chú')->limit(40)->placeholder('—'),
                TextColumn::make('status')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) { 'open' => 'Chờ xử lý', 'resolved' => 'Đã xử lý', 'dismissed' => 'Bỏ qua', default => $state })
                    ->color(fn (string $state) => match ($state) { 'open' => 'warning', 'resolved' => 'success', default => 'gray' }),
                TextColumn::make('reporter.name')->label('Người báo'),
                TextColumn::make('created_at')->label('Lúc')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Trạng thái')->options(['open' => 'Chờ xử lý', 'resolved' => 'Đã xử lý', 'dismissed' => 'Bỏ qua']),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label('Đã xử lý')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Report $record) => $record->status === 'open' && auth()->user()?->isStaff())
                    ->action(function (Report $record) {
                        app(ResolveReport::class)($record, auth()->user(), 'resolved');
                    }),
                Action::make('dismiss')
                    ->label('Bỏ qua')
                    ->icon('heroicon-o-x-mark')
                    ->visible(fn (Report $record) => $record->status === 'open' && auth()->user()?->isStaff())
                    ->action(function (Report $record) {
                        app(ResolveReport::class)($record, auth()->user(), 'dismissed');
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListReports::route('/')];
    }
}
