<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsFeedback extends Model
{
    protected $table = 'news_feedback';

    protected $fillable = ['news_uid', 'news_item_id', 'title', 'topic', 'keywords', 'value'];

    protected function casts(): array
    {
        return ['keywords' => 'array', 'value' => 'integer'];
    }
}
