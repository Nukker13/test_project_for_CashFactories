<?php

namespace Tests\Unit;

use App\Models\NewsItem;
use App\Services\News\NewsRanker;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class NewsRankerTest extends TestCase
{
    private CarbonImmutable $now;

    private array $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = CarbonImmutable::parse('2026-12-12 18:00:00');
        $this->s = array_map('floatval', config('adaptation'));
    }

    private function item(int $id, string $topic, ?string $published = '2026-12-12 17:00:00', array $keywords = [], int $source = 1): NewsItem
    {
        $item = new NewsItem;
        $item->forceFill([
            'id' => $id, 'source_id' => $source, 'uid' => "u{$id}", 'title' => "T{$id}", 'topic' => $topic,
            'keywords' => $keywords, 'published_at' => $published,
        ]);

        return $item;
    }

    private function w(array $topics = [], array $keywords = []): array
    {
        $obj = fn ($k, $v) => (object) ['key' => $k, 'weight' => $v, 'likes' => $v > 0 ? 1 : 0, 'dislikes' => $v < 0 ? 1 : 0];

        return [
            'topic' => array_combine(array_keys($topics), array_map($obj, array_keys($topics), $topics)),
            'keyword' => array_combine(array_keys($keywords), array_map($obj, array_keys($keywords), $keywords)),
        ];
    }

    private function ids(array $ranked): array
    {
        return array_map(fn ($r) => $r['item']->id, $ranked);
    }

    public function test_interest_lifts_topic_and_explains_why(): void
    {
        $items = [$this->item(1, 'sport'), $this->item(2, 'tech', '2026-12-12 10:00:00')];

        $noInterests = (new NewsRanker)->rank($items, [], $this->w(), $this->s, $this->now);
        $this->assertSame([1, 2], $this->ids($noInterests)); // только свежесть

        $ranked = (new NewsRanker)->rank($items, ['tech'], $this->w(), $this->s, $this->now);
        $this->assertSame([2, 1], $this->ids($ranked));
        $this->assertStringContainsString('в ваших интересах', $ranked[0]['reasons'][0]['text']);
        $this->assertSame(3.0, $ranked[0]['reasons'][0]['value']);
        $this->assertEqualsWithDelta(3.83, $ranked[0]['score'], 0.01); // 3 + свежесть (8 ч из 48)
    }

    public function test_learned_topic_and_keywords_change_order(): void
    {
        $items = [$this->item(1, 'sport', keywords: ['футбол']), $this->item(2, 'sport', keywords: ['хоккей']), $this->item(3, 'tech')];

        $ranked = (new NewsRanker)->rank($items, [], $this->w(['sport' => -2.0], ['хоккей' => 1.5]), $this->s, $this->now);

        $this->assertSame([3, 2, 1], $this->ids($ranked));
        $texts = array_column($ranked[1]['reasons'], 'text');
        $this->assertTrue((bool) array_filter($texts, fn ($t) => str_contains($t, 'Ваши отметки по теме «Спорт»')));
        $this->assertTrue((bool) array_filter($texts, fn ($t) => str_contains($t, '«хоккей…» +1.5')));
    }

    public function test_keyword_contribution_is_capped(): void
    {
        $items = [$this->item(1, 'tech', null, ['a1', 'a2', 'a3', 'a4'])];

        $ranked = (new NewsRanker)->rank($items, [], $this->w([], ['a1' => 2.0, 'a2' => 2.0, 'a3' => 2.0, 'a4' => 2.0]), $this->s, $this->now);

        $this->assertSame(3.0, $ranked[0]['score']);
    }

    public function test_freshness_decays_and_missing_date_scores_zero(): void
    {
        $items = [$this->item(1, 'tech', '2026-12-10 17:00:00'), $this->item(2, 'tech', null), $this->item(3, 'tech', '2026-12-12 18:00:00')];

        $ranked = (new NewsRanker)->rank($items, [], $this->w(), $this->s, $this->now);

        $this->assertSame(3, $ranked[0]['item']->id);
        $this->assertSame(1.0, $ranked[0]['score']);
        $this->assertSame(0.0, $ranked[1]['score']);
        $this->assertSame(0.0, $ranked[2]['score']);
    }

    public function test_disliking_everything_still_shows_everything(): void
    {
        $items = [$this->item(1, 'sport'), $this->item(2, 'tech')];

        $ranked = (new NewsRanker)->rank($items, [], $this->w(['sport' => -4.0, 'tech' => -4.0]), $this->s, $this->now);

        $this->assertCount(2, $ranked);
        $this->assertLessThan(0, $ranked[0]['score']);
    }

    public function test_diversity_limits_one_source_but_fills_when_nothing_else(): void
    {
        $items = [];
        for ($i = 1; $i <= 8; $i++) {
            $items[] = $this->item($i, 'tech', source: 1);
        }
        $items[] = $this->item(100, 'sport', '2026-12-11 18:00:00', source: 2);

        $ranked = (new NewsRanker)->rank($items, ['tech'], $this->w(), $this->s, $this->now);
        $sources = array_map(fn ($r) => $r['item']->source_id, $ranked);

        $this->assertSame([1, 1, 1, 1, 1, 1, 1, 1, 2], $sources); // другого мало — добор из того же источника, порядок по скору
        $this->assertCount(9, $ranked);
    }

    public function test_top_size_limits_output(): void
    {
        $items = [];
        for ($i = 1; $i <= 40; $i++) {
            $items[] = $this->item($i, 'tech', source: $i);
        }

        $this->assertCount(20, (new NewsRanker)->rank($items, [], $this->w(), $this->s, $this->now));
    }
}
