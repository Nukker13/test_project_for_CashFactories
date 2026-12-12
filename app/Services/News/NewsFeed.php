<?php

namespace App\Services\News;

use App\Models\NewsItem;
use App\Models\NewsSource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Состояние плитки новостей: кэш из БД + обновление лент, если кэш старше STALE_MINUTES.
 */
class NewsFeed
{
    public const STALE_MINUTES = 15;

    /** Минимальный интервал между ручными обновлениями (защита от повторных кликов). */
    public const MIN_REFRESH_SECONDS = 30;

    public function __construct(private readonly FeedFetcher $fetcher) {}

    /** Упавший источник перезапрашивается раньше, чем истекает кэш успешных. */
    public const ERROR_RETRY_MINUTES = 3;

    /** @return string done | fresh | throttled | busy */
    public function refreshIfStale(): string
    {
        NewsSource::syncFromConfig();
        $now = CarbonImmutable::now();

        $stale = NewsSource::query()
            ->where(fn ($q) => $q->whereNull('last_fetched_at')
                ->orWhere(fn ($q) => $q->where('last_status', 'ok')->where('last_fetched_at', '<', $now->subMinutes(self::STALE_MINUTES)))
                ->orWhere(fn ($q) => $q->where('last_status', 'error')->where('last_fetched_at', '<', $now->subMinutes(self::ERROR_RETRY_MINUTES))))
            ->exists();

        return $stale ? $this->refresh() : 'fresh';
    }

    /** Обновить сейчас: done — загружено; throttled — обновлялись только что; busy — уже идёт в другом запросе. */
    public function refresh(): string
    {
        if ($this->recentlyFetched()) {
            return 'throttled';
        }

        // Блокировка: два параллельных запроса не грузят ленты дважды.
        $result = Cache::lock('news:fetch', 60)->get(function () {
            if ($this->recentlyFetched()) { // перепроверка внутри блокировки
                return 'throttled';
            }
            $this->fetcher->fetchAll();

            return 'done';
        });

        return $result === false ? 'busy' : $result;
    }

    private function recentlyFetched(): bool
    {
        $last = NewsSource::query()->max('last_fetched_at');

        return $last !== null && CarbonImmutable::parse($last)->greaterThan(CarbonImmutable::now()->subSeconds(self::MIN_REFRESH_SECONDS));
    }

    /** @return Collection<int, NewsItem> */
    public function items(): Collection
    {
        return NewsItem::query()
            ->with('source')
            ->orderByRaw('published_at IS NULL')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(1000) // весь кэш за KEEP_DAYS дней: ранжируются все, а не только свежие
            ->get();
    }

    /** @return Collection<int, NewsSource> */
    public function sources(): Collection
    {
        return NewsSource::query()->orderBy('id')->get();
    }

    /**
     * ok — все источники ответили; partial — часть недоступна; stale — все недоступны, показан кэш;
     * empty — все недоступны и кэша нет; pending — ленты ещё не загружались.
     */
    public function state(Collection $sources, int $itemsCount): string
    {
        $failed = $sources->where('last_status', 'error')->count();

        return match (true) {
            $sources->whereNotNull('last_fetched_at')->isEmpty() => 'pending',
            $failed === 0 => 'ok',
            $failed < $sources->count() => 'partial',
            $itemsCount > 0 => 'stale',
            default => 'empty',
        };
    }
}
