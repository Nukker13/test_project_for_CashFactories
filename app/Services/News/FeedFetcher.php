<?php

namespace App\Services\News;

use App\Models\NewsItem;
use App\Models\NewsSource;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Загрузка всех RSS-лент параллельно (Http::pool), статус по каждому источнику.
 * Ошибка одного источника не мешает остальным; новости упавшего источника остаются в кэше.
 */
class FeedFetcher
{
    public const TIMEOUT = 6;

    public const KEEP_DAYS = 3;

    public function __construct(
        private readonly RssParser $parser,
        private readonly TopicClassifier $classifier,
        private readonly KeywordExtractor $keywords,
    ) {}

    /** @return array<string, array{status: string, error: ?string, new: int}> по slug источника */
    public function fetchAll(): array
    {
        NewsSource::syncFromConfig();
        $sources = NewsSource::query()->orderBy('id')->get()->keyBy('slug');

        $responses = Http::pool(fn (Pool $pool) => $sources->map(
            fn (NewsSource $s) => $pool->as($s->slug)
                ->timeout(self::TIMEOUT)
                ->connectTimeout(4)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; MyDayDashboard/1.0; +local test task)'])
                ->get($s->url)
        )->all());

        $report = [];
        $now = CarbonImmutable::now();
        foreach ($sources as $slug => $source) {
            $report[$slug] = $this->handle($source, $responses[$slug] ?? null, $now);
        }

        $this->prune($now);

        return $report;
    }

    /** @return array{status: string, error: ?string, new: int} */
    private function handle(NewsSource $source, mixed $response, CarbonImmutable $now): array
    {
        try {
            if (! $response instanceof Response) {
                throw new RssParseException($this->connectionError($response));
            }
            if (! $response->successful()) {
                throw new RssParseException('сервер ответил HTTP '.$response->status());
            }

            $items = $this->parser->parse($response->body());
            $new = $this->store($source, $items, $now);

            $source->update([
                'last_fetched_at' => $now, 'last_success_at' => $now,
                'last_status' => 'ok', 'last_error' => null, 'items_count' => count($items),
            ]);

            return ['status' => 'ok', 'error' => null, 'new' => $new];
        } catch (Throwable $e) {
            $error = $e instanceof RssParseException ? $e->getMessage() : 'ошибка обработки ленты';
            $source->update(['last_fetched_at' => $now, 'last_status' => 'error', 'last_error' => mb_substr($error, 0, 500)]);
            if (! $e instanceof RssParseException) {
                report($e);
            }

            return ['status' => 'error', 'error' => $error, 'new' => 0];
        }
    }

    private function connectionError(mixed $e): string
    {
        $message = $e instanceof Throwable ? mb_strtolower($e->getMessage()) : '';

        return match (true) {
            str_contains($message, 'timed out') || str_contains($message, 'timeout') => 'источник не ответил за '.self::TIMEOUT.' с',
            str_contains($message, 'resolve') => 'не удалось найти сервер (нет сети или неверный адрес)',
            default => 'не удалось подключиться к источнику',
        };
    }

    /** @param list<array{title: string, link: string, summary: ?string, categories: list<string>, published_at: ?CarbonImmutable}> $items */
    private function store(NewsSource $source, array $items, CarbonImmutable $now): int
    {
        return DB::transaction(fn () => $this->storeItems($source, $items, $now));
    }

    private function storeItems(NewsSource $source, array $items, CarbonImmutable $now): int
    {
        $new = 0;
        foreach ($items as $item) {
            $uid = sha1(self::normalizeLink($item['link']));
            $normalizedTitle = self::normalizeTitle($item['title']);
            $titleHash = sha1($normalizedTitle);

            // Правило дублей: та же ссылка → уже есть. Тот же заголовок в ДРУГОЙ ленте за 48 часов → это та же
            // новость у другого издания, храним первую. Короткие типовые заголовки («Итоги дня») так не сравниваем.
            $duplicate = NewsItem::query()->where('uid', $uid)->exists()
                || (mb_strlen($normalizedTitle) >= 15 && NewsItem::query()
                    ->where('title_hash', $titleHash)
                    ->where('source_id', '!=', $source->id)
                    ->where('fetched_at', '>=', $now->subHours(48))
                    ->exists());
            if ($duplicate) {
                continue;
            }

            NewsItem::query()->insertOrIgnore([
                'source_id' => $source->id,
                'uid' => $uid,
                'title_hash' => $titleHash,
                'title' => $item['title'],
                'link' => $item['link'],
                'summary' => $item['summary'],
                'categories' => json_encode($item['categories'], JSON_UNESCAPED_UNICODE),
                'topic' => $this->classifier->classify($source->slug, $source->topic, $item['categories'], $item['title']),
                'keywords' => json_encode($this->keywords->extract($item['title']), JSON_UNESCAPED_UNICODE),
                'published_at' => $item['published_at'],
                'fetched_at' => $now,
            ]);
            $new++;
        }

        return $new;
    }

    /** Кэш не растёт бесконечно: новости старше KEEP_DAYS дней удаляются. */
    private function prune(CarbonImmutable $now): void
    {
        NewsItem::query()->where('fetched_at', '<', $now->subDays(self::KEEP_DAYS))->delete();
    }

    /** Ссылка без utm-меток, фрагмента и завершающего слэша, хост в нижнем регистре. */
    public static function normalizeLink(string $link): string
    {
        $parts = parse_url(trim($link));
        if ($parts === false || ! isset($parts['host'])) {
            return mb_strtolower(trim($link));
        }

        $query = '';
        if (isset($parts['query'])) {
            parse_str($parts['query'], $params);
            $params = array_filter($params, fn ($k) => ! str_starts_with((string) $k, 'utm_'), ARRAY_FILTER_USE_KEY);
            ksort($params);
            $query = $params ? '?'.http_build_query($params) : '';
        }

        $host = preg_replace('/^www\./', '', mb_strtolower($parts['host']));

        return $host.rtrim($parts['path'] ?? '', '/').$query;
    }

    public static function normalizeTitle(string $title): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', str_replace('ё', 'е', mb_strtolower($title))) ?? '');
    }
}
