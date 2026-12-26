<?php

namespace App\Models;

use App\Enums\CommentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    /** @use HasFactory<\Database\Factories\CommentFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'idea_id',
        'user_id',
        'parent_id',
        'type',
        'body',
        'client_token',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => CommentType::class,
            'resolved_at' => 'datetime',
            'edited_at' => 'datetime',
            'hidden_at' => 'datetime',
            'deleted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function idea(): BelongsTo
    {
        return $this->belongsTo(Idea::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('hidden_at')->whereNull('deleted_at');
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    public function wasEdited(): bool
    {
        return $this->edited_at !== null;
    }
}
