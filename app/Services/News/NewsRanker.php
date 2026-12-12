<?php

namespace App\Services\News;

use App\Models\NewsItem;
use App\Support\Topics;
use Carbon\CarbonImmutable;

/**
 * Прозрачный скор новости: score = интерес профиля + выученный вес темы + вклад слов + свежесть.
 * Каждое слагаемое попадает в «Почему здесь» (F7, L10). Ничего не скрывается: отрицательный
 * скор только опускает новость, а в подборке не больше max_per_source новостей одного источника.
 */
class NewsRanker
{
    /**
     * @param  iterable<NewsItem>  $items
     * @param  list<string>  $interests
     * @param  array{topic: array<string, object>, keyword: array<string, object>}  $weights
     * @param  array<string, float>  $s  параметры из AdaptationService::settings()
     * @return list<array{item: NewsItem, score: float, reasons: list<array{text: string, value: float}>}>
     */
    public function rank(iterable $items, array $interests, array $weights, array $s, CarbonImmutable $now): array
    {
        $interestSet = array_flip($interests);
        $scored = [];

        foreach ($items as $item) {
            $reasons = [];

            if (isset($interestSet[$item->topic])) {
                $reasons[] = ['text' => 'Тема «'.Topics::name($item->topic).'» — в ваших интересах', 'value' => $s['interest_weight']];
            }

            if ($w = $weights['topic'][$item->topic] ?? null) {
                if ((float) $w->weight !== 0.0) {
                    $reasons[] = ['text' => sprintf('Ваши отметки по теме «%s»: интересно %d, не интересно %d', Topics::name($item->topic), $w->likes, $w->dislikes), 'value' => (float) $w->weight];
                }
            }

            $kwSum = 0.0;
            $matched = [];
            foreach ($item->keywords ?? [] as $kw) {
                if (($kwWeight = $weights['keyword'][$kw] ?? null) && (float) $kwWeight->weight !== 0.0) {
                    $kwSum += (float) $kwWeight->weight;
                    $matched[] = sprintf('«%s…» %+.1f', $kw, $kwWeight->weight);
                }
            }
            if ($matched !== []) {
                $kwSum = max(-$s['keywords_total_limit'], min($s['keywords_total_limit'], $kwSum));
                $reasons[] = ['text' => 'Слова из отмеченных новостей: '.implode(', ', $matched), 'value' => $kwSum];
            }

            if ($item->published_at) {
                $ageHours = max(0, $item->published_at->diffInMinutes($now)) / 60;
                $fresh = $s['freshness_weight'] * max(0, 1 - $ageHours / $s['freshness_hours']);
                if ($fresh > 0.005) {
                    $reasons[] = ['text' => 'Свежая: '.$this->age($ageHours), 'value' => $fresh];
                }
            }

            $scored[] = [
                'item' => $item,
                'score' => round(array_sum(array_column($reasons, 'value')), 2),
                'reasons' => array_map(fn ($r) => ['text' => $r['text'], 'value' => round($r['value'], 2)], $reasons),
            ];
        }

        usort($scored, fn ($a, $b) => [$b['score'], $b['item']->published_at?->getTimestamp() ?? 0, $b['item']->id]
            <=> [$a['score'], $a['item']->published_at?->getTimestamp() ?? 0, $a['item']->id]);

        return $this->diversify($scored, (int) $s['max_per_source'], (int) $s['top_size']);
    }

    /** Топ без перекоса в один источник; если других новостей нет — добираем из отложенных. */
    private function diversify(array $scored, int $perSource, int $size): array
    {
        $top = [];
        $deferred = [];
        $perCount = [];

        foreach ($scored as $rank => $row) {
            $row['rank'] = $rank;
            if (count($top) >= $size) {
                break;
            }
            $sid = $row['item']->source_id;
            if (($perCount[$sid] ?? 0) < $perSource) {
                $top[] = $row;
                $perCount[$sid] = ($perCount[$sid] ?? 0) + 1;
            } else {
                $deferred[] = $row;
            }
        }

        // Добор из отложенных (если других источников не хватило) — в общем порядке скора.
        $result = array_merge($top, array_slice($deferred, 0, max(0, $size - count($top))));
        usort($result, fn ($a, $b) => $a['rank'] <=> $b['rank']);

        return array_map(function ($row) {
            unset($row['rank']);

            return $row;
        }, $result);
    }

    private function age(float $hours): string
    {
        if ($hours < 1) {
            return 'меньше часа назад';
        }
        $h = (int) floor($hours);

        return $h.' '.\App\Support\Ru::plural($h, 'час', 'часа', 'часов').' назад';
    }
}
