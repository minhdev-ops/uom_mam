<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ShowcaseScreenshot extends Model
{
    public $timestamps = false;

    protected $fillable = ['showcase_id', 'path', 'sort_order'];

    public function showcase(): BelongsTo
    {
        return $this->belongsTo(Showcase::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
