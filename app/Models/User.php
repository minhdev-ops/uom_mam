<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'google_id',
        'role',
        'terms_accepted_at',
        'notify_email',
        'bio',
    ];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'banned_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'notify_email' => 'boolean',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function ideas(): HasMany
    {
        return $this->hasMany(Idea::class, 'author_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function showcases(): HasMany
    {
        return $this->hasMany(Showcase::class, 'author_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    /** BR-A3: tài khoản bị khoá vẫn xem được, không ghi được. */
    public function canWrite(): bool
    {
        return ! $this->isBanned() && $this->hasVerifiedEmail();
    }

    public function displayName(): string
    {
        return $this->name ?? 'Người dùng đã xóa';
    }

    /** BR-A5: mật khẩu quản trị cần mạnh; quá 180 ngày thì nhắc đổi. */
    public function passwordIsStale(): bool
    {
        return $this->password_changed_at === null
            || $this->password_changed_at->lt(now()->subDays(180));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff() && ! $this->isBanned();
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\VerifyEmail);
    }
}
