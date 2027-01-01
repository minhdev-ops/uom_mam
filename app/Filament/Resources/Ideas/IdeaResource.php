<?php

namespace App\Filament\Resources\Ideas;

use App\Actions\Moderation\ApproveIdea;
use App\Actions\Moderation\HideIdea;
use App\Actions\Moderation\MarkDuplicate;
use App\Actions\Moderation\RejectIdea;
use App\Actions\Moderation\RestoreIdea;
use App\Actions\Moderation\ToggleCommentsLock;
use App\Enums\IdeaState;
use App\Enums\ProgressStatus;
use App\Filament\Resources\Ideas\Pages\ListIdeas;
use App\Filament\Resources\Ideas\Pages\ViewIdea;
use App\Models\Idea;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class IdeaResource extends Resource
{
    protected static ?string $model = Idea::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationLabel = 'Ý tưởng';

    protected static ?string $modelLabel = 'ý tưởng';

    protected static ?string $pluralModelLabel = 'Ý tưởng';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            \Filament\Infolists\Components\TextEntry::make('title')->label('Tiêu đề')->columnSpanFull(),
            \Filament\Infolists\Components\TextEntry::make('author.name')->label('Tác giả'),
            \Filament\Infolists\Components\TextEntry::make('is_anonymous')->label('Ẩn danh')->formatStateUsing(fn ($state) => $state ? '🕶️ Có' : 'Không'),
            \Filament\Infolists\Components\TextEntry::make('state')->label('Hiển thị')->formatStateUsing(fn ($state) => $state instanceof IdeaState ? $state->label() : IdeaState::from((string) $state)->label()),
            \Filament\Infolists\Components\TextEntry::make('progress_status')->label('Tiến độ')->formatStateUsing(fn ($state) => ($s = $state instanceof ProgressStatus ? $state : ProgressStatus::from((string) $state))->emoji().' '.$s->label()),
            \Filament\Infolists\Components\TextEntry::make('tags.name')->label('Tag')->badge()->placeholder('—'),
            \Filament\Infolists\Components\TextEntry::make('problem')->label('Vấn đề')->columnSpanFull(),
            \Filament\Infolists\Components\TextEntry::make('solution')->label('Giải pháp')->columnSpanFull(),
            \Filament\Infolists\Components\TextEntry::make('audience')->label('Đối tượng hưởng lợi')->columnSpanFull(),
            \Filament\Infolists\Components\TextEntry::make('product_url')->label('Link sản phẩm')->placeholder('—')->columnSpanFull(),
            \Filament\Infolists\Components\TextEntry::make('need_count')->label('🙋 Nhu cầu'),
            \Filament\Infolists\Components\TextEntry::make('feasible_count')->label('🛠️ Khả thi'),
            \Filament\Infolists\Components\TextEntry::make('pay_count')->label('💳 Trả tiền'),
            \Filament\Infolists\Components\TextEntry::make('comment_count')->label('💬 Bình luận'),
            \Filament\Infolists\Components\TextEntry::make('fork_count')->label('🌿 Fork'),
            \Filament\Infolists\Components\TextEntry::make('content_version')->label('Bản nội dung'),
            \Filament\Infolists\Components\TextEntry::make('published_at')->label('Xuất bản lúc')->dateTime('d/m/Y H:i')->placeholder('—'),
            \Filament\Infolists\Components\TextEntry::make('duplicateOf.title')->label('Trùng với')->placeholder('—'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Tiêu đề')->searchable()->limit(50)->wrap()->width('18rem'),
                TextColumn::make('author.name')->label('Tác giả')->searchable()->formatStateUsing(fn ($state, Idea $record) => $record->is_anonymous ? '🕶️ Ẩn danh' : $state),
                TextColumn::make('state')->label('Hiển thị')->badge()->formatStateUsing(fn ($state) => $state instanceof IdeaState ? $state->label() : IdeaState::from((string) $state)->label())->color(fn ($state) => ($state instanceof IdeaState ? $state : IdeaState::from((string) $state))->color()),
                TextColumn::make('progress_status')->label('Tiến độ')->badge()->formatStateUsing(fn ($state) => ($s = $state instanceof ProgressStatus ? $state : ProgressStatus::from((string) $state))->emoji().' '.$s->label())->color(fn ($state) => ($state instanceof ProgressStatus ? $state : ProgressStatus::from((string) $state))->color()),
                TextColumn::make('need_count')->label('🙋')->numeric()->sortable(),
                TextColumn::make('feasible_count')->label('🛠️')->numeric()->sortable(),
                TextColumn::make('pay_count')->label('💳')->numeric()->sortable(),
                TextColumn::make('comment_count')->label('💬')->numeric()->sortable(),
                TextColumn::make('fork_count')->label('🌿')->numeric()->sortable(),
                TextColumn::make('published_at')->label('Xuất bản')->dateTime('d/m/Y H:i')->sortable()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('state')->label('Trạng thái')->options(collect(IdeaState::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
                SelectFilter::make('progress_status')->label('Tiến độ')->options(collect(ProgressStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
                SelectFilter::make('tags')->label('Tag')->relationship('tags', 'name')->multiple(),
            ])
            ->recordActions([
                ViewAction::make()->label('Xem'),
                Action::make('approve')
                    ->label('Duyệt đăng')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Idea $record) => $record->state === IdeaState::Pending && auth()->user()?->isStaff())
                    ->requiresConfirmation()
                    ->action(function (Idea $record) {
                        try {
                            app(ApproveIdea::class)($record, auth()->user());
                        } catch (\App\Exceptions\DomainException $e) {
                            \Filament\Notifications\Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Trả về nháp')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->visible(fn (Idea $record) => $record->state === IdeaState::Pending && auth()->user()?->isStaff())
                    ->schema([Textarea::make('reason')->label('Lý do trả bài')->required()->minLength(5)->maxLength(255)])
                    ->action(function (Idea $record, array $data) {
                        try {
                            app(RejectIdea::class)($record, auth()->user(), $data['reason']);
                        } catch (\App\Exceptions\DomainException $e) {
                            \Filament\Notifications\Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('hide')
                    ->label('Ẩn bài')
                    ->icon('heroicon-o-eye-slash')
                    ->color('danger')
                    ->visible(fn (Idea $record) => $record->state !== IdeaState::Hidden && auth()->user()?->isStaff())
                    ->schema([Textarea::make('reason')->label('Lý do ẩn bài')->required()->minLength(5)->maxLength(255)])
                    ->action(function (Idea $record, array $data) {
                        app(HideIdea::class)($record, auth()->user(), $data['reason']);
                    }),
                Action::make('restore')
                    ->label('Khôi phục')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('success')
                    ->visible(fn (Idea $record) => $record->state === IdeaState::Hidden && auth()->user()?->isStaff())
                    ->schema([Textarea::make('reason')->label('Lý do khôi phục')->required()->minLength(5)->maxLength(255)])
                    ->action(function (Idea $record, array $data) {
                        app(RestoreIdea::class)($record, auth()->user(), $data['reason']);
                    }),
                Action::make('markDuplicate')
                    ->label('Gắn là trùng')
                    ->icon('heroicon-o-document-duplicate')
                    ->visible(fn (Idea $record) => auth()->user()?->isStaff() && $record->duplicate_of_id === null)
                    ->schema([
                        Select::make('duplicate_of_id')->label('Bài gốc')
                            ->options(fn (Idea $record) => Idea::query()->published()->where('id', '!=', $record->id)->orderByDesc('published_at')->limit(200)->pluck('title', 'id'))
                            ->searchable()->required(),
                        Textarea::make('reason')->label('Lý do (không bắt buộc)')->maxLength(255),
                    ])
                    ->action(function (Idea $record, array $data) {
                        $original = Idea::findOrFail($data['duplicate_of_id']);
                        app(MarkDuplicate::class)($record, auth()->user(), $original, $data['reason'] ?? null);
                    }),
                Action::make('toggleLock')
                    ->label(fn (Idea $record) => $record->comments_locked ? 'Mở bình luận' : 'Khoá bình luận')
                    ->icon('heroicon-o-lock-closed')
                    ->visible(fn () => auth()->user()?->isStaff())
                    ->action(function (Idea $record) {
                        app(ToggleCommentsLock::class)($record, auth()->user(), $record->comments_locked ? 'Mở khoá bình luận' : 'Khoá bình luận');
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIdeas::route('/'),
            'view' => ViewIdea::route('/{record}'),
        ];
    }
}
