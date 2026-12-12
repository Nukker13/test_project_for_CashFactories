<?php

namespace Tests\Feature;

use App\Models\NewsItem;
use App\Models\NewsSource;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-12-12 18:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** @var array<string, mixed> url => ответ; меняется между запросами внутри теста */
    private array $responses = [];

    private bool $faked = false;

    /** Все 10 лент отвечают своими фикстурами; $override — подмена ответа для отдельных slug. */
    private function fakeFeeds(array $override = []): void
    {
        foreach (require app_path('Data/sources.php') as $slug => $source) {
            $this->responses[$source['url']] = $override[$slug]
                ?? Http::response(file_get_contents(base_path("tests/Fixtures/rss/{$slug}.xml")), 200);
        }

        // Один фейк на тест: повторный Http::fake() не перекрыл бы первые заглушки.
        if (! $this->faked) {
            Http::fake(fn ($request) => value($this->responses[$request->url()] ?? Http::response('not found', 404), $request));
            $this->faked = true;
        }
    }

    private function htmx(string $uri)
    {
        return $this->get($uri, ['HX-Request' => 'true']);
    }

    public function test_dashboard_has_lazy_news_tile_with_skeleton(): void
    {
        Http::fake();

        $this->get('/')->assertSee('hx-get="'.route('news.index').'"', false)->assertSee('news-skeleton', false);
        Http::assertNothingSent(); // кабинет не ждёт RSS
    }

    public function test_all_sources_ok(): void
    {
        $this->fakeFeeds();

        $response = $this->htmx('/news')->assertOk()->assertSee('ответили: 10')->assertDontSee('недоступен');
        $item = NewsItem::query()->with('source')->first();

        $response->assertSee($item->source->name)
            ->assertSee('target="_blank" rel="noopener noreferrer nofollow"', false)
            ->assertDontSee('<html', false); // фрагмент, не страница

        $this->assertSame(10, NewsSource::query()->where('last_status', 'ok')->count());
        $this->assertGreaterThan(60, NewsItem::count());
    }

    public function test_one_source_down_others_shown(): void
    {
        $this->fakeFeeds([
            'tass' => Http::response('Server error', 500),
            'habr' => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
            'filmru' => Http::response(file_get_contents(base_path('tests/Fixtures/rss/broken.xml'))),
            'stopgame' => Http::response(file_get_contents(base_path('tests/Fixtures/rss/empty.xml'))),
        ]);

        $this->htmx('/news')
            ->assertOk()
            ->assertSee('Источник «ТАСС» недоступен: сервер ответил HTTP 500.')
            ->assertSee('Источник «Хабр» недоступен: источник не ответил за 6 с.')
            ->assertSee('Источник «Film.ru» недоступен: некорректный XML.')
            ->assertSee('Источник «StopGame» недоступен: в ленте нет новостей.')
            ->assertSee('ответили: 6');

        $this->assertGreaterThan(0, NewsItem::count());
    }

    public function test_all_down_without_cache_shows_error_and_no_items(): void
    {
        $this->fakeFeeds(array_fill_keys(array_keys(require app_path('Data/sources.php')), Http::response('', 503)));

        $this->htmx('/news')->assertOk()->assertSee('Не удалось загрузить ни одну ленту')->assertSee('Выдуманных новостей мы не показываем');
        $this->assertSame(0, NewsItem::count());
    }

    public function test_all_down_with_cache_shows_cache_with_time(): void
    {
        $this->fakeFeeds();
        $this->htmx('/news');
        $title = NewsItem::query()->orderByDesc('published_at')->first()->title;

        CarbonImmutable::setTestNow('2026-12-12 19:00:00');
        $this->fakeFeeds(array_fill_keys(array_keys(require app_path('Data/sources.php')), Http::response('', 503)));

        $this->htmx('/news')
            ->assertSee('Сейчас ни один источник не отвечает')
            ->assertSee('последнее успешное обновление — 12.12 18:00')
            ->assertSee($title);
    }

    public function test_cache_is_used_within_15_minutes(): void
    {
        $this->fakeFeeds();
        $this->htmx('/news');
        Http::assertSentCount(10);

        CarbonImmutable::setTestNow('2026-12-12 18:10:00');
        $this->htmx('/news');
        Http::assertSentCount(10);

        CarbonImmutable::setTestNow('2026-12-12 18:16:00');
        $this->htmx('/news');
        Http::assertSentCount(20);
    }

    public function test_manual_refresh_is_throttled(): void
    {
        $this->fakeFeeds();
        $this->htmx('/news');

        $this->post('/news/refresh', [], ['HX-Request' => 'true'])->assertSee('подождите полминуты');
        Http::assertSentCount(10);

        CarbonImmutable::setTestNow('2026-12-12 18:01:00');
        $this->post('/news/refresh', [], ['HX-Request' => 'true'])->assertSee('Ленты обновлены.');
        Http::assertSentCount(20);

        $this->post('/news/refresh')->assertRedirect(route('news.index'));
    }

    public function test_html_entities_escaped_and_duplicates_skipped(): void
    {
        $this->fakeFeeds([
            'lenta' => Http::response(file_get_contents(base_path('tests/Fixtures/rss/entities.xml'))),
            'tass' => Http::response(file_get_contents(base_path('tests/Fixtures/rss/duplicates.xml'))),
            'rbc' => Http::response(file_get_contents(base_path('tests/Fixtures/rss/duplicates.xml'))),
        ]);

        $html = $this->htmx('/news')->getContent();

        $this->assertStringContainsString('&quot;Яндекс&quot; представил', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<b>Жирный</b>', $html);
        $this->assertSame(2, NewsItem::query()->whereIn('source_id', NewsSource::query()->whereIn('slug', ['tass', 'rbc'])->pluck('id'))->count());
    }

    public function test_page_works_without_htmx(): void
    {
        $this->fakeFeeds();

        $this->get('/news')->assertOk()->assertSee('<html', false)->assertSee('Новости для вас')->assertSee('В кабинет');
    }

    public function test_old_items_are_pruned(): void
    {
        $this->fakeFeeds();
        $this->htmx('/news');
        $count = NewsItem::count();

        CarbonImmutable::setTestNow('2026-12-16 18:00:00');
        $this->fakeFeeds(array_fill_keys(array_keys(require app_path('Data/sources.php')), Http::response('', 503)));
        $this->htmx('/news');

        $this->assertGreaterThan(0, $count);
        $this->assertSame(0, NewsItem::count());
    }

    private function feedXml(array $items): string
    {
        $xml = '<rss><channel>';
        foreach ($items as [$title, $link]) {
            $xml .= "<item><title>{$title}</title><link>{$link}</link></item>";
        }

        return $xml.'</channel></rss>';
    }

    public function test_title_dedup_only_across_sources_and_not_for_short_titles(): void
    {
        $this->fakeFeeds([
            'lenta' => Http::response($this->feedXml([
                ['Итоги дня', 'https://lenta.ru/1'],
                ['Учёные нашли воду на далёкой планете', 'https://lenta.ru/2'],
                ['Учёные нашли воду на далёкой планете', 'https://lenta.ru/3'],
            ])),
            'tass' => Http::response($this->feedXml([
                ['Итоги дня', 'https://tass.ru/1'],
                ['Учёные нашли воду на далёкой планете!', 'https://tass.ru/2'],
            ])),
        ]);

        $this->htmx('/news');

        $this->assertSame(2, NewsItem::query()->where('title', 'Итоги дня')->count()); // короткий типовой — не дубль
        $this->assertSame(2, NewsItem::query()->where('title', 'like', 'Учёные нашли%')->count()); // в одной ленте с разными ссылками — оба; копия из ТАСС — нет
    }

    public function test_failed_sources_are_retried_after_3_minutes(): void
    {
        $this->fakeFeeds(array_fill_keys(array_keys(require app_path('Data/sources.php')), Http::response('', 503)));
        $this->htmx('/news')->assertSee('Не удалось загрузить ни одну ленту');
        Http::assertSentCount(10);

        CarbonImmutable::setTestNow('2026-12-12 18:02:00');
        $this->htmx('/news');
        Http::assertSentCount(10);

        CarbonImmutable::setTestNow('2026-12-12 18:04:00');
        $this->fakeFeeds();
        $this->htmx('/news')->assertSee('ответили: 10');
        Http::assertSentCount(20);
    }

    public function test_busy_lock_shows_progress_and_retries(): void
    {
        $this->fakeFeeds();
        $lock = \Illuminate\Support\Facades\Cache::lock('news:fetch', 60);
        $lock->get();

        $this->htmx('/news')->assertSee('Загружаем ленты…')->assertSee('load delay:3s', false);
        $this->post('/news/refresh', [], ['HX-Request' => 'true'])->assertSee('Обновление уже идёт');
        Http::assertNothingSent();

        $lock->release();
        $this->htmx('/news')->assertSee('ответили: 10');
    }

    public function test_long_unbroken_title_renders_with_wrapping(): void
    {
        $this->fakeFeeds(['lenta' => Http::response($this->feedXml([[str_repeat('Оченьдлинноеслово', 40), 'https://lenta.ru/long']]))]);

        $this->htmx('/news')->assertOk()->assertSee('[overflow-wrap:anywhere]', false);
    }
}
