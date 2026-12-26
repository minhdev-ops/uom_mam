<?php

namespace App\Filament\Resources\ModerationLogs;

use App\Filament\Resources\ModerationLogs\Pages\ListModerationLogs;
use App\Models\ModerationLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ModerationLogResource extends Resource
{
    protected static ?string $model = ModerationLog::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Nhật ký kiểm duyệt';

    protected static ?string $modelLabel = 'nhật ký';

    protected static ?string $pluralModelLabel = 'Nhật ký kiểm duyệt';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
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
                TextColumn::make('created_at')->label('Lúc')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('actor.name')->label('Người thao tác')->placeholder('Hệ thống')->searchable(),
                TextColumn::make('action')->label('Hành động')->badge(),
                TextColumn::make('target_type')->label('Loại đích'),
                TextColumn::make('target_id')->label('ID đích'),
                TextColumn::make('reason')->label('Lý do')->limit(60)->wrap()->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('action')->label('Hành động')->options(fn () => ModerationLog::query()->distinct()->pluck('action', 'action')->all()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListModerationLogs::route('/')];
    }
}
