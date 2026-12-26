<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Showcase extends Model
{
    /** @use HasFactory<\Database\Factories\ShowcaseFactory> */
    use HasFactory;

    public const PLATFORMS = [
        'web' => 'Website / Web app',
        'mobile' => 'Ứng dụng di động',
        'khac' => 'Khác',
    ];

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'description',
        'platform',
        'url',
        'state',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function screenshots(): HasMany
    {
        return $this->hasMany(ShowcaseScreenshot::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('state', 'published');
    }

    public function isOwner(?User $user): bool
    {
        return $user !== null && $user->id === $this->author_id;
    }

    public function isHidden(): bool
    {
        return $this->state === 'hidden';
    }

    public function pageUrl(): string
    {
        return route('showcases.show', $this->id.'-'.$this->slug);
    }

    public function coverUrl(): ?string
    {
        $first = $this->screenshots->first() ?? $this->screenshots()->first();

        return $first?->url();
    }

    public function platformLabel(): string
    {
        return self::PLATFORMS[$this->platform] ?? 'Khác';
    }

    public function platformEmoji(): string
    {
        return match ($this->platform) {
            'web' => '🌐',
            'mobile' => '📱',
            default => '🧩',
        };
    }

    public function makeSlug(): string
    {
        return Str::limit(Str::slug($this->title), 110, '') ?: 'san-pham';
    }
}
