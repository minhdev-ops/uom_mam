<?php

namespace App\Filament\Resources\Users;

use App\Actions\Moderation\BanUser;
use App\Actions\Moderation\UnbanUser;
use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Người dùng';

    protected static ?string $modelLabel = 'người dùng';

    protected static ?string $pluralModelLabel = 'Người dùng';

    public static function canCreate(): bool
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
                TextColumn::make('name')->label('Tên')->searchable(),
                TextColumn::make('username')->label('Tên đăng nhập')->searchable()->placeholder('—'),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('role')->label('Vai trò')->badge()->formatStateUsing(fn ($state) => ($state instanceof UserRole ? $state : UserRole::from((string) $state))->label())->color(fn ($state) => ($state instanceof UserRole ? $state : UserRole::from((string) $state))->value === 'admin' ? 'danger' : (($state instanceof UserRole ? $state : UserRole::from((string) $state))->value === 'moderator' ? 'warning' : 'gray')),
                TextColumn::make('banned_at')->label('Bị khoá')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextColumn::make('created_at')->label('Tham gia')->dateTime('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Vai trò')->options(collect(UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()),
                TernaryFilter::make('banned')->label('Bị khoá')->queries(
                    true: fn ($q) => $q->whereNotNull('banned_at'),
                    false: fn ($q) => $q->whereNull('banned_at'),
                ),
            ])
            ->recordActions([
                Action::make('ban')
                    ->label('Khoá tài khoản')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (User $record) => $record->banned_at === null && auth()->user()?->isStaff() && auth()->id() !== $record->id)
                    ->schema([
                        Toggle::make('purge_votes')->label('Hủy toàn bộ phiếu của tài khoản này')->helperText('Dùng khi khoá tài khoản spam. Phiếu bị xoá và bộ đếm được đếm lại.'),
                        Textarea::make('reason')->label('Lý do khoá')->required()->minLength(5)->maxLength(255),
                    ])
                    ->action(function (User $record, array $data) {
                        app(BanUser::class)($record, auth()->user(), $data['reason'], (bool) ($data['purge_votes'] ?? false));
                    }),
                Action::make('unban')
                    ->label('Mở khoá')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->visible(fn (User $record) => $record->banned_at !== null && auth()->user()?->isStaff())
                    ->action(function (User $record) {
                        app(UnbanUser::class)($record, auth()->user(), 'Mở khoá từ trang quản trị');
                    }),
                Action::make('changeRole')
                    ->label('Đổi vai trò')
                    ->icon('heroicon-o-user-circle')
                    ->visible(fn (User $record) => auth()->user()?->isAdmin() && auth()->id() !== $record->id)
                    ->schema([
                        Select::make('role')->label('Vai trò mới')->options(collect(UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all())->required(),
                    ])
                    ->action(function (User $record, array $data) {
                        $role = UserRole::from($data['role']);
                        if (! Gate::forUser(auth()->user())->allows('changeRole', [$record, $role])) {
                            \Filament\Notifications\Notification::make()->title('Không thể đổi vai trò')->danger()->body('Không được tự hạ quyền của mình hoặc để hệ thống hết quản trị viên.')->send();
                            return;
                        }
                        $record->update(['role' => $role]);
                        \Filament\Notifications\Notification::make()->title('Đã đổi vai trò')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListUsers::route('/')];
    }
}
