<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdeaRevision extends Model
{
    /** @use HasFactory<\Database\Factories\IdeaRevisionFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['idea_id', 'version', 'title', 'problem', 'solution', 'audience'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function idea(): BelongsTo
    {
        return $this->belongsTo(Idea::class);
    }
}
