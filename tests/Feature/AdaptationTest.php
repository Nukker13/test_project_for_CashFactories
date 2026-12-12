<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\NewsFeedback;
use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Models\Profile;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdaptationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-12-12 18:00:00');
        Http::fake(); // ленты «свежие» — загрузка не нужна
        NewsSource::syncFromConfig();
        NewsSource::query()->update(['last_fetched_at' => now(), 'last_success_at' => now(), 'last_status' => 'ok']);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function news(string $title, string $topic, array $keywords, string $published, string $source = 'lenta'): NewsItem
    {
        return NewsItem::query()->create([
            'source_id' => NewsSource::query()->where('slug', $source)->value('id'),
            'uid' => sha1($title), 'title_hash' => sha1($title), 'title' => $title, 'link' => 'https://example.com/'.md5($title),
            'summary' => null, 'categories' => [], 'topic' => $topic, 'keywords' => $keywords,
            'published_at' => $published, 'fetched_at' => now(),
        ]);
    }

    private function feed(): string
    {
        return $this->get('/news', ['HX-Request' => 'true'])->assertOk()->getContent();
    }

    /** Порядок заголовков в подборке. */
    private function order(): array
    {
        preg_match_all('~<a href="https://example.com/[^"]+"[^>]*>\s*(.+?)<span~s', $this->feed(), $m);

        return array_map('trim', $m[1]);
    }

    private function seedNews(): array
    {
        return [
            'sport' => $this->news('Футбольный клуб выиграл кубок', 'sport', ['футбол', 'выигра', 'кубок'], '2026-12-12 17:50:00', 'championat'),
            'tech' => $this->news('Нейросеть научилась писать код', 'tech', ['нейрос', 'научил', 'писать'], '2026-12-12 12:00:00', 'habr'),
            'tech2' => $this->news('Новая нейросеть для врачей', 'tech', ['нейрос', 'врачей'], '2026-12-12 06:00:00', '3dnews'),
            'science' => $this->news('Учёные открыли планету', 'science', ['ученые', 'открыл', 'планет'], '2026-12-12 15:00:00', 'nplus1'),
        ];
    }

    public function test_like_lifts_topic_and_similar_words_and_panel_shows_weights(): void
    {
        $n = $this->seedNews();
        $this->assertSame('Футбольный клуб выиграл кубок', $this->order()[0]);

        $html = $this->post("/news/{$n['tech']->id}/feedback", ['value' => 1], ['HX-Request' => 'true'])
            ->assertOk()
            ->assertSee('Отмечено «интересно»')
            ->assertSee('hx-swap-oob="true"', false) // панель весов обновилась вместе с подборкой
            ->assertSee('↑', false)
            ->getContent();

        $this->assertStringContainsString('Ваши отметки по теме «Технологии»: интересно 1, не интересно 0', $html);
        $this->assertSame(['Нейросеть научилась писать код', 'Новая нейросеть для врачей'], array_slice($this->order(), 0, 2));
        $this->assertDatabaseHas('adaptation_weights', ['kind' => 'topic', 'key' => 'tech', 'weight' => 1.0]);
        $this->assertDatabaseHas('adaptation_weights', ['kind' => 'keyword', 'key' => 'нейрос', 'weight' => 0.5]);

        $this->get('/')->assertSee('Адаптация подборки')->assertSee('нейрос… +0.5');
    }

    public function test_dislike_lowers_topic(): void
    {
        $n = $this->seedNews();

        $this->post("/news/{$n['sport']->id}/feedback", ['value' => -1], ['HX-Request' => 'true'])->assertSee('Отмечено «не интересно»');

        $this->assertSame('Футбольный клуб выиграл кубок', last($this->order()));
    }

    public function test_repeat_click_cancels_and_switch_recomputes_without_inflation(): void
    {
        $n = $this->seedNews();
        $url = "/news/{$n['tech']->id}/feedback";

        $this->post($url, ['value' => 1], ['HX-Request' => 'true']);
        $this->post($url, ['value' => 1], ['HX-Request' => 'true'])->assertSee('Отметка снята');
        $this->assertSame(0, NewsFeedback::count());
        $this->assertSame(0, DB::table('adaptation_weights')->count());

        $this->post($url, ['value' => 1], ['HX-Request' => 'true']);
        $this->post($url, ['value' => -1], ['HX-Request' => 'true']);
        $this->assertSame(1, NewsFeedback::count());
        $this->assertDatabaseHas('adaptation_weights', ['kind' => 'topic', 'key' => 'tech', 'weight' => -1.0, 'likes' => 0, 'dislikes' => 1]);
    }

    public function test_interest_change_reorders_and_shows_shift(): void
    {
        $this->seedNews();
        $this->post('/profile', ['birth_date' => '1990-01-01', 'interests' => ['sport']]);
        $this->feed();
        $this->assertSame('Футбольный клуб выиграл кубок', $this->order()[0]);

        $this->post('/profile', ['birth_date' => '1990-01-01', 'interests' => ['science']])->assertSessionHas('status', fn ($m) => str_contains($m, 'пересчитана'));
        $html = $this->feed();

        $this->assertStringContainsString('Тема «Наука» — в ваших интересах', $html);
        $this->assertMatchesRegularExpression('~↑\d~u', $html);
        $this->assertSame('Учёные открыли планету', $this->order()[0]);
        $this->assertDoesNotMatchRegularExpression('~↑\d~u', $this->feed()); // обычная перезагрузка — без стрелок
    }

    public function test_mark_can_be_removed_from_panel(): void
    {
        $n = $this->seedNews();
        $this->post("/news/{$n['sport']->id}/feedback", ['value' => -1], ['HX-Request' => 'true']);

        $this->get('/')->assertSee('Снять отметку: Футбольный клуб выиграл кубок', false)
            ->assertSee('action="'.route('news.feedback', $n['sport']->id).'"', false);
    }

    public function test_no_interests_note(): void
    {
        $this->seedNews();

        $this->assertStringContainsString('Интересы не заданы', $this->feed());
    }

    public function test_disliking_everything_keeps_feed_and_explains(): void
    {
        $n = $this->seedNews();
        foreach ($n as $item) {
            $this->post("/news/{$item->id}/feedback", ['value' => -1], ['HX-Request' => 'true']);
        }

        $this->assertCount(4, $this->order());
        $this->assertStringContainsString('новости не скрываются, а только опускаются', $this->feed());
    }

    public function test_reset_restores_order_and_keeps_profile_and_habits(): void
    {
        $n = $this->seedNews();
        $this->post('/profile', ['birth_date' => '1990-01-01', 'interests' => ['sport']]);
        $this->post('/habits', ['name' => 'Зарядка']);
        $before = $this->order();

        $this->post("/news/{$n['sport']->id}/feedback", ['value' => -1], ['HX-Request' => 'true']);
        $this->post("/news/{$n['science']->id}/feedback", ['value' => 1], ['HX-Request' => 'true']);
        $this->assertNotSame($before, $this->order());

        $this->post('/adaptation/reset')->assertRedirect(route('dashboard').'#adaptation')->assertSessionHas('status', fn ($m) => str_starts_with($m, 'Адаптация сброшена'));

        $this->assertSame($before, $this->order());
        $this->assertSame(0, NewsFeedback::count());
        $this->assertSame(0, DB::table('adaptation_weights')->count());
        $this->assertSame(['sport'], Profile::current()->interests);
        $this->assertSame(1, Habit::count());
        $this->assertGreaterThan(0, DB::table('adaptation_settings')->count()); // начальные параметры остаются

        $this->post('/adaptation/reset')->assertSessionHas('status', 'Сбрасывать нечего — адаптация уже в начальном состоянии.');
    }

    public function test_feedback_survives_news_pruning(): void
    {
        $n = $this->seedNews();
        $this->post("/news/{$n['tech']->id}/feedback", ['value' => 1], ['HX-Request' => 'true']);

        $n['tech']->delete();
        app(\App\Services\News\AdaptationService::class)->recompute();

        $this->assertSame(1, NewsFeedback::count());
        $this->assertDatabaseHas('adaptation_weights', ['kind' => 'topic', 'key' => 'tech', 'weight' => 1.0]);
    }

    public function test_bad_feedback_requests(): void
    {
        $n = $this->seedNews();

        $this->post('/news/99999/feedback', ['value' => 1], ['HX-Request' => 'true'])->assertOk()->assertSee('уже удалена из кэша');
        $this->post("/news/{$n['tech']->id}/feedback", ['value' => 5], ['HX-Request' => 'true'])->assertSee('Некорректная отметка');
        $this->post("/news/{$n['tech']->id}/feedback", ['value' => ['x']])->assertRedirect(route('news.index'));
        $this->post("/news/{$n['tech']->id}/feedback", ['value' => 1])->assertRedirect(route('news.index')); // без JS
        $this->assertSame(1, NewsFeedback::count());
    }
}
