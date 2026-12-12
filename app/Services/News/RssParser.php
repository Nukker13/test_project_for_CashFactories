<?php

namespace App\Services\News;

use Carbon\CarbonImmutable;
use SimpleXMLElement;
use Throwable;

/**
 * Разбор RSS 2.0 (и простого Atom) в плоский список новостей.
 * Битый XML, HTML вместо ленты и пустая лента → RssParseException (источник помечается ошибочным).
 */
class RssParser
{
    public const SUMMARY_LIMIT = 300;

    /**
     * @return list<array{title: string, link: string, summary: ?string, categories: list<string>, published_at: ?CarbonImmutable}>
     */
    public function parse(string $body): array
    {
        $body = trim($body);
        if ($body === '') {
            throw new RssParseException('пустой ответ');
        }

        $previous = libxml_use_internal_errors(true);
        try {
            // LIBXML_NONET: внешние сущности не загружаются (защита от XXE).
            $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if ($xml === false) {
            throw new RssParseException('некорректный XML');
        }

        $entries = match (true) {
            isset($xml->channel) => $this->rssItems($xml),
            $xml->getName() === 'feed' => $this->atomEntries($xml),
            default => throw new RssParseException('ответ не похож на RSS-ленту'),
        };

        $items = array_values(array_filter($entries));
        if ($items === []) {
            throw new RssParseException('в ленте нет новостей');
        }

        return $items;
    }

    /** @return list<?array> */
    private function rssItems(SimpleXMLElement $xml): array
    {
        $items = [];
        foreach ($xml->channel->item as $item) {
            $categories = [];
            foreach ($item->category as $category) {
                $categories[] = $this->text((string) $category);
            }

            $items[] = $this->item(
                (string) $item->title,
                (string) ($item->link ?: $item->guid),
                (string) $item->description,
                $categories,
                (string) ($item->pubDate ?: $item->children('dc', true)->date),
            );
        }

        return $items;
    }

    /** @return list<?array> */
    private function atomEntries(SimpleXMLElement $xml): array
    {
        $items = [];
        foreach ($xml->entry as $entry) {
            $link = '';
            foreach ($entry->link as $l) {
                if ((string) $l['rel'] === '' || (string) $l['rel'] === 'alternate') {
                    $link = (string) $l['href'];
                    break;
                }
            }
            $categories = [];
            foreach ($entry->category as $c) {
                $categories[] = $this->text((string) $c['term']);
            }

            $items[] = $this->item((string) $entry->title, $link, (string) ($entry->summary ?: $entry->content), $categories, (string) ($entry->published ?: $entry->updated));
        }

        return $items;
    }

    /** @param list<string> $categories */
    private function item(string $title, string $link, string $description, array $categories, string $date): ?array
    {
        $title = $this->text($title);
        $link = trim($link);

        // Без заголовка или с небезопасной ссылкой (javascript:, data:) новость не показываем.
        // filter_var не используем: он отбрасывает корректные кириллические ссылки.
        if ($title === '' || ! preg_match('~^https?://[^\s/?#]+~iu', $link) || mb_strlen($link) > 1000) {
            return null;
        }

        $summary = $this->text($description);
        if (mb_strlen($summary) > self::SUMMARY_LIMIT) {
            $summary = rtrim(mb_substr($summary, 0, self::SUMMARY_LIMIT - 1)).'…';
        }

        return [
            'title' => mb_substr($title, 0, 500),
            'link' => $link,
            'summary' => $summary === '' ? null : $summary,
            'categories' => array_values(array_unique(array_filter($categories))),
            'published_at' => $this->date($date),
        ];
    }

    /**
     * HTML-сущности и теги → чистый текст. Удаляются только настоящие теги (<b>, </p>, <br/>):
     * «Курс упал <70 руб.» не обрезается, как это сделал бы strip_tags.
     * Второе декодирование — для двойных сущностей вроде &amp;quot; (выводится всё равно через экранирование Blade).
     */
    public function text(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $value) ?? '';
        $value = preg_replace('~<!--.*?-->|</?[a-z][a-z0-9]*(?:\s[^<>]*)?/?>~is', ' ', $value) ?? '';
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    private function date(string $value): ?CarbonImmutable
    {
        $value = trim($value);
        // Без цифр это не дата («tomorrow», «now» Carbon бы принял).
        if ($value === '' || ! preg_match('/\d/', $value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::parse($value)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }

        // Даты «из будущего» (кривые часы источника) не должны навсегда закрепить новость наверху.
        return $date->isFuture() ? CarbonImmutable::now() : $date;
    }
}
