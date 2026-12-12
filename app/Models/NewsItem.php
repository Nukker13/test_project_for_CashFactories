<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['source_id', 'uid', 'title_hash', 'title', 'link', 'summary', 'categories', 'topic', 'keywords', 'published_at', 'fetched_at'];

    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'keywords' => 'array',
            'published_at' => 'immutable_datetime',
            'fetched_at' => 'immutable_datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(NewsSource::class, 'source_id');
    }
}
