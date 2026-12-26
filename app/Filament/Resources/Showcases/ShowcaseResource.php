<?php

namespace App\Filament\Resources\Showcases;

use App\Actions\Moderation\HideShowcase;
use App\Actions\Moderation\RestoreShowcase;
use App\Filament\Resources\Showcases\Pages\ListShowcases;
use App\Filament\Resources\Showcases\Pages\ViewShowcase;
use App\Models\Showcase;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ShowcaseResource extends Resource
{
    protected static ?string $model = Showcase::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationLabel = 'Sản phẩm trưng bày';

    protected static ?string $modelLabel = 'sản phẩm trưng bày';

    protected static ?string $pluralModelLabel = 'Sản phẩm trưng bày';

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
            TextEntry::make('title')->label('Tiêu đề')->columnSpanFull(),
            TextEntry::make('author.name')->label('Người đăng'),
            TextEntry::make('platform')->label('Nền tảng')->formatStateUsing(fn ($state) => Showcase::PLATFORMS[$state] ?? $state),
            TextEntry::make('state')->label('Hiển thị')->badge()->formatStateUsing(fn ($state) => $state === 'hidden' ? 'Đang ẩn' : 'Đang hiện')->color(fn ($state) => $state === 'hidden' ? 'warning' : 'success'),
            TextEntry::make('url')->label('Link sản phẩm')->url(fn (Showcase $record) => $record->url)->columnSpanFull(),
            TextEntry::make('description')->label('Mô tả')->columnSpanFull(),
            ImageEntry::make('screenshots.path')->label('Ảnh chụp màn hình')->disk('public')->height(160)->columnSpanFull(),
            TextEntry::make('published_at')->label('Đăng lúc')->dateTime('d/m/Y H:i')->placeholder('—'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Tiêu đề')->searchable()->limit(50)->wrap()->width('18rem'),
                TextColumn::make('author.name')->label('Người đăng')->searchable(),
                TextColumn::make('platform')->label('Nền tảng')->badge()->formatStateUsing(fn ($state) => Showcase::PLATFORMS[$state] ?? $state),
                TextColumn::make('state')->label('Hiển thị')->badge()->formatStateUsing(fn ($state) => $state === 'hidden' ? 'Đang ẩn' : 'Đang hiện')->color(fn ($state) => $state === 'hidden' ? 'warning' : 'success'),
                TextColumn::make('screenshots_count')->label('📸')->counts('screenshots'),
                TextColumn::make('published_at')->label('Đăng lúc')->dateTime('d/m/Y H:i')->sortable()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('platform')->label('Nền tảng')->options(Showcase::PLATFORMS),
                SelectFilter::make('state')->label('Hiển thị')->options(['published' => 'Đang hiện', 'hidden' => 'Đang ẩn']),
            ])
            ->defaultSort('published_at', 'desc')
            ->recordActions([
                ViewAction::make()->label('Xem'),
                Action::make('hide')
                    ->label('Ẩn sản phẩm')
                    ->icon('heroicon-o-eye-slash')
                    ->color('danger')
                    ->visible(fn (Showcase $record) => $record->state !== 'hidden' && auth()->user()?->isStaff())
                    ->schema([Textarea::make('reason')->label('Lý do ẩn sản phẩm')->required()->minLength(5)->maxLength(255)])
                    ->action(function (Showcase $record, array $data) {
                        app(HideShowcase::class)($record, auth()->user(), $data['reason']);
                    }),
                Action::make('restore')
                    ->label('Khôi phục')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('success')
                    ->visible(fn (Showcase $record) => $record->state === 'hidden' && auth()->user()?->isStaff())
                    ->schema([Textarea::make('reason')->label('Lý do khôi phục')->required()->minLength(5)->maxLength(255)])
                    ->action(function (Showcase $record, array $data) {
                        app(RestoreShowcase::class)($record, auth()->user(), $data['reason']);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShowcases::route('/'),
            'view' => ViewShowcase::route('/{record}'),
        ];
    }
}
