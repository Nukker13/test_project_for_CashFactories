<?php

namespace Tests\Unit;

use App\Services\News\RssParseException;
use App\Services\News\RssParser;
use Tests\TestCase;

class RssParserTest extends TestCase
{
    private function fixture(string $name): string
    {
        return file_get_contents(base_path("tests/Fixtures/rss/{$name}"));
    }

    public function test_parses_all_real_feed_fixtures(): void
    {
        foreach (['lenta', 'tass', 'rbc', 'habr', '3dnews', 'nplus1', 'nakedscience', 'championat', 'stopgame', 'filmru'] as $slug) {
            $items = (new RssParser)->parse($this->fixture("{$slug}.xml"));

            $this->assertNotEmpty($items, $slug);
            foreach ($items as $item) {
                $this->assertNotSame('', $item['title'], $slug);
                $this->assertMatchesRegularExpression('~^https?://~', $item['link'], $slug);
            }
        }
    }

    public function test_broken_empty_and_html_are_errors(): void
    {
        foreach (['broken.xml' => 'некорректный XML', 'empty.xml' => 'нет новостей', 'not-rss.html' => 'не похож'] as $file => $msg) {
            try {
                (new RssParser)->parse($this->fixture($file));
                $this->fail("{$file} should fail");
            } catch (RssParseException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }

        $this->expectException(RssParseException::class);
        (new RssParser)->parse('');
    }

    public function test_entities_and_tags_become_plain_text(): void
    {
        $items = (new RssParser)->parse($this->fixture('entities.xml'));

        $this->assertSame('"Яндекс" представил новые возможности', $items[0]['title']);
        $this->assertSame('"Компания" объявила о расширении', $items[0]['summary']);
        $this->assertSame('Жирный заголовок «в кавычках»', $items[1]['title']);
        $this->assertSame('Это тестовое описание с HTML', $items[1]['summary']);
        $this->assertStringNotContainsString('alert', $items[1]['summary']);
        $this->assertSame('Заголовок с тире — вот так', $items[2]['title']);
    }

    public function test_minimal_items_without_description_and_date(): void
    {
        $items = (new RssParser)->parse($this->fixture('minimal.xml'));

        $this->assertCount(2, $items);
        $this->assertNull($items[0]['summary']);
        $this->assertNull($items[0]['published_at']);
    }

    public function test_unsafe_links_and_empty_titles_are_skipped(): void
    {
        $xml = '<rss><channel>'
            .'<item><title>XSS</title><link>javascript:alert(1)</link></item>'
            .'<item><title></title><link>https://example.com/a</link></item>'
            .'<item><title>OK</title><link>https://example.com/ok</link><pubDate>not a date</pubDate></item>'
            .'</channel></rss>';

        $items = (new RssParser)->parse($xml);

        $this->assertCount(1, $items);
        $this->assertSame('OK', $items[0]['title']);
        $this->assertNull($items[0]['published_at']);
    }

    public function test_xxe_entities_are_not_expanded(): void
    {
        $xml = '<?xml version="1.0"?><!DOCTYPE r [<!ENTITY x SYSTEM "file:///etc/passwd">]>'
            .'<rss><channel><item><title>t &x;</title><link>https://example.com/x</link></item></channel></rss>';

        try {
            $items = (new RssParser)->parse($xml);
            $this->assertStringNotContainsString('root:', $items[0]['title']);
        } catch (RssParseException) {
            $this->assertTrue(true); // тоже допустимо: лента отклонена
        }
    }

    public function test_long_summary_is_truncated(): void
    {
        $xml = '<rss><channel><item><title>T</title><link>https://example.com/t</link><description>'.str_repeat('слово ', 200).'</description></item></channel></rss>';

        $summary = (new RssParser)->parse($xml)[0]['summary'];

        $this->assertLessThanOrEqual(RssParser::SUMMARY_LIMIT, mb_strlen($summary));
        $this->assertStringEndsWith('…', $summary);
    }

    public function test_cyrillic_links_and_less_than_sign_survive(): void
    {
        $xml = '<rss><channel>'
            .'<item><title>Курс упал &lt;70 руб. &amp; вырос</title><link>https://пример.рф/новость/1</link><description>&lt;p&gt;Абзац&lt;/p&gt; a &lt;b рост</description><pubDate>tomorrow</pubDate></item>'
            .'<item><title>Длинная</title><link>https://example.com/'.str_repeat('a', 1000).'</link></item>'
            .'</channel></rss>';

        $items = (new RssParser)->parse($xml);

        $this->assertCount(1, $items);
        $this->assertSame('Курс упал <70 руб. & вырос', $items[0]['title']);
        $this->assertSame('https://пример.рф/новость/1', $items[0]['link']);
        $this->assertSame('Абзац a <b рост', $items[0]['summary']);
        $this->assertNull($items[0]['published_at']);
    }
}
