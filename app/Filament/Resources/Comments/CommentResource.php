<?php

namespace App\Filament\Resources\Comments;

use App\Actions\Moderation\HideComment;
use App\Filament\Resources\Comments\Pages\ListComments;
use App\Models\Comment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Bình luận';

    protected static ?string $modelLabel = 'bình luận';

    protected static ?string $pluralModelLabel = 'Bình luận';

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
                TextColumn::make('body')->label('Nội dung')->limit(60)->searchable()->wrap(),
                TextColumn::make('idea.title')->label('Ý tưởng')->limit(40)->searchable(),
                TextColumn::make('user.name')->label('Người viết')->searchable(),
                TextColumn::make('type')->label('Loại')->badge()->formatStateUsing(fn ($state) => $state?->label() ?? 'Trả lời')->color(fn ($state) => $state?->value === 'flaw' ? 'danger' : 'warning'),
                TextColumn::make('created_at')->label('Lúc')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('hidden_at')->label('Ẩn lúc')->dateTime('d/m/Y H:i')->placeholder('Chưa ẩn'),
            ])
            ->filters([
                TernaryFilter::make('hidden')->label('Bị ẩn')->queries(
                    true: fn ($query) => $query->whereNotNull('hidden_at'),
                    false: fn ($query) => $query->whereNull('hidden_at'),
                ),
            ])
            ->recordActions([
                Action::make('hide')
                    ->label('Ẩn bình luận')
                    ->icon('heroicon-o-eye-slash')
                    ->color('danger')
                    ->visible(fn (Comment $record) => $record->hidden_at === null && auth()->user()?->isStaff())
                    ->schema([Textarea::make('reason')->label('Lý do ẩn bình luận')->required()->minLength(5)->maxLength(255)])
                    ->action(function (Comment $record, array $data) {
                        app(HideComment::class)($record, auth()->user(), $data['reason']);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListComments::route('/')];
    }
}
