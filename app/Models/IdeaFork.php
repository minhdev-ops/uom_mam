<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IdeaFork extends Model
{
    /** @use HasFactory<\Database\Factories\IdeaForkFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $primaryKey = 'child_idea_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'child_idea_id',
        'parent_idea_id',
        'root_idea_id',
        'source_revision_id',
        'forked_by',
        'depth',
        'change_summary',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'depth' => 'integer',
            'published_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Idea::class, 'child_idea_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Idea::class, 'parent_idea_id');
    }

    public function root(): BelongsTo
    {
        return $this->belongsTo(Idea::class, 'root_idea_id');
    }

    public function sourceRevision(): BelongsTo
    {
        return $this->belongsTo(IdeaRevision::class, 'source_revision_id');
    }

    public function forker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forked_by');
    }

    public function siblings(): HasMany
    {
        return $this->hasMany(self::class, 'parent_idea_id', 'parent_idea_id');
    }
}
