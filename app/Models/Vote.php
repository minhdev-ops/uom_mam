<?php

namespace App\Models;

use App\Enums\VoteCriterion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vote extends Model
{
    public $timestamps = false;

    protected $fillable = ['idea_id', 'user_id', 'criterion', 'content_version'];

    protected $primaryKey = null;

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'criterion' => VoteCriterion::class,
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
}
