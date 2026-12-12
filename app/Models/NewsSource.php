<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsSource extends Model
{
    public $timestamps = false;

    protected $fillable = ['slug', 'name', 'url', 'topic', 'last_fetched_at', 'last_success_at', 'last_status', 'last_error', 'items_count'];

    protected function casts(): array
    {
        return ['last_fetched_at' => 'immutable_datetime', 'last_success_at' => 'immutable_datetime', 'items_count' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(NewsItem::class, 'source_id');
    }

    /** Синхронизировать таблицу со справочником app/Data/sources.php (URL и названия — из справочника). */
    public static function syncFromConfig(): void
    {
        $config = require app_path('Data/sources.php');
        foreach ($config as $slug => $source) {
            static::query()->updateOrCreate(['slug' => $slug], $source);
        }
        static::query()->whereNotIn('slug', array_keys($config))->delete();
    }
}
