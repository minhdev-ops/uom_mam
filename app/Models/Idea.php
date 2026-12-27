<?php

namespace App\Models;

use App\Enums\IdeaState;
use App\Enums\ProgressStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Idea extends Model
{
    /** @use HasFactory<\Database\Factories\IdeaFactory> */
    use HasFactory;

    protected $fillable = [
        'public_id',
        'author_id',
        'client_token',
        'title',
        'slug',
        'problem',
        'solution',
        'audience',
        'state',
        'progress_status',
        'product_url',
        'content_hash',
        'search_text',
        'duplicate_of_id',
        'comments_locked',
        'is_anonymous',
    ];

    protected function casts(): array
    {
        return [
            'state' => IdeaState::class,
            'progress_status' => ProgressStatus::class,
            'published_at' => 'datetime',
            'deleted_at' => 'datetime',
            'comments_locked' => 'boolean',
            'is_anonymous' => 'boolean',
            'content_version' => 'integer',
            'lock_version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $idea) {
            $idea->public_id ??= Str::lower(Str::random(10));
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'idea_tags');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(IdeaRevision::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function rootComments(): HasMany
    {
        return $this->comments()->whereNull('parent_id');
    }

    public function visibleRootComments(): HasMany
    {
        return $this->rootComments()->whereNull('hidden_at')->whereNull('deleted_at');
    }

    public function fork(): HasOne
    {
        return $this->hasOne(IdeaFork::class, 'child_idea_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(IdeaFork::class, 'parent_idea_id');
    }

    public function forks(): HasMany
    {
        return $this->hasMany(IdeaFork::class, 'root_idea_id');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('state', IdeaState::Published);
    }

    public function scopeVisibleInFeed(Builder $query): Builder
    {
        return $query->where('state', IdeaState::Published)->whereNull('duplicate_of_id');
    }

    public function isPublished(): bool
    {
        return $this->state === IdeaState::Published;
    }

    public function isDraft(): bool
    {
        return $this->state === IdeaState::Draft;
    }

    public function authorLabel(): string
    {
        if ($this->is_anonymous) {
            return 'Ẩn danh';
        }

        return $this->author?->displayName() ?? 'Người dùng đã xóa';
    }

    public function url(): string
    {
        return route('ideas.show', $this->public_id.'-'.($this->slug ?: 'y-tuong'));
    }

    public function treeUrl(): string
    {
        return route('ideas.tree', $this->public_id.'-'.($this->slug ?: 'y-tuong'));
    }

    public function excerpt(int $length = 160): string
    {
        return Str::limit((string) $this->problem, $length);
    }

    public function voteCounts(): array
    {
        return [
            'need' => $this->need_count,
            'feasible' => $this->feasible_count,
            'pay' => $this->pay_count,
        ];
    }
}
