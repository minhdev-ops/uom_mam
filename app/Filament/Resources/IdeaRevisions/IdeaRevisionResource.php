<?php

namespace App\Filament\Resources\IdeaRevisions;

use App\Filament\Resources\IdeaRevisions\Pages\ListIdeaRevisions;
use App\Models\IdeaRevision;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class IdeaRevisionResource extends Resource
{
    protected static ?string $model = IdeaRevision::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Lịch sử nội dung';

    protected static ?string $modelLabel = 'bản sửa';

    protected static ?string $pluralModelLabel = 'Lịch sử nội dung ý tưởng';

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
                TextColumn::make('idea.title')->label('Ý tưởng')->limit(50)->searchable(),
                TextColumn::make('version')->label('Bản')->sortable(),
                TextColumn::make('title')->label('Tiêu đề lúc đó')->limit(40),
                TextColumn::make('created_at')->label('Lúc')->dateTime('d/m/Y H:i:s')->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListIdeaRevisions::route('/')];
    }
}
