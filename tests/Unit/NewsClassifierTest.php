<?php

namespace Tests\Unit;

use App\Services\News\FeedFetcher;
use App\Services\News\KeywordExtractor;
use App\Services\News\TopicClassifier;
use Tests\TestCase;

class NewsClassifierTest extends TestCase
{
    public function test_topic_priority_category_then_source_then_keywords(): void
    {
        $c = new TopicClassifier;

        $this->assertSame('sport', $c->classify('lenta', null, ['Спорт'], 'Что угодно'));
        $this->assertSame('politics', $c->classify('rbc', 'economy', ['Политика'], 'Что угодно'));
        $this->assertSame('economy', $c->classify('rbc', 'economy', ['Неизвестная рубрика'], 'Что угодно'));
        $this->assertSame('tech', $c->classify('habr', 'tech', [], 'Что угодно'));
        $this->assertSame('science', $c->classify('lenta', null, ['Авто'], 'Учёные нашли новую планету'));
        $this->assertSame('general', $c->classify('lenta', null, [], 'Просто заголовок'));
    }

    public function test_keywords_are_stemmed_and_filtered(): void
    {
        $k = new KeywordExtractor;

        $this->assertSame(['нейрос', 'научил', 'писать', 'стихи'], $k->extract('Нейросеть научилась писать стихи'));
        $this->assertSame([], $k->extract('Он и она в мае'));
        $this->assertSame($k->extract('Нейросети'), $k->extract('нейросетью'));
    }

    public function test_link_normalization_for_dedup(): void
    {
        $this->assertSame(
            FeedFetcher::normalizeLink('https://www.Example.com/news/1/?utm_source=rss&utm_medium=x#top'),
            FeedFetcher::normalizeLink('http://example.com/news/1'),
        );
        $this->assertNotSame(FeedFetcher::normalizeLink('https://example.com/a?id=1'), FeedFetcher::normalizeLink('https://example.com/a?id=2'));
        $this->assertSame(FeedFetcher::normalizeTitle('«Ёлка»  — новости!'), FeedFetcher::normalizeTitle('елка новости'));
    }
}
