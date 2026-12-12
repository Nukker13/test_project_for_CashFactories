<?php

namespace App\Services\News;

use App\Models\NewsFeedback;
use App\Models\NewsItem;
use Illuminate\Support\Facades\DB;

/**
 * Адаптация подборки по отметкам «интересно / не интересно» (F9, G2, G3).
 *
 * Сигналы хранятся в news_feedback; веса тем и слов — чистая функция от этого лога
 * (compute), результат материализуется в adaptation_weights. Поэтому нет дрейфа от повторов,
 * отмена и смена отметки пересчитываются точно, а сброс = очистка лога и весов.
 */
class AdaptationService
{
    /** @return array<string, float> */
    public function settings(): array
    {
        $stored = DB::table('adaptation_settings')->pluck('value', 'key')->map(fn ($v) => (float) $v)->all();
        $defaults = array_map('floatval', config('adaptation'));

        $missing = array_diff_key($defaults, $stored);
        if ($missing !== []) {
            DB::table('adaptation_settings')->insertOrIgnore(
                array_map(fn ($k, $v) => ['key' => $k, 'value' => $v], array_keys($missing), $missing)
            );
        }

        return array_intersect_key($stored + $defaults, $defaults);
    }

    /**
     * Отметка новости. Повтор той же отметки — отмена; противоположная — замена.
     *
     * @return int|null итоговая отметка: 1, −1 или null (снята)
     */
    public function mark(NewsItem $item, int $value): ?int
    {
        $value = $value > 0 ? 1 : -1;

        $result = DB::transaction(function () use ($item, $value) {
            $existing = NewsFeedback::query()->where('news_uid', $item->uid)->first();

            if ($existing && $existing->value === $value) {
                $existing->delete();

                return null;
            }

            NewsFeedback::query()->updateOrCreate(['news_uid' => $item->uid], [
                'news_item_id' => $item->id,
                'title' => $item->title,
                'topic' => $item->topic,
                'keywords' => $item->keywords,
                'value' => $value,
            ]);

            return $value;
        });

        $this->recompute();

        return $result;
    }

    /** @return array<string, int> uid → отметка */
    public function marks(): array
    {
        return NewsFeedback::query()->pluck('value', 'news_uid')->map(fn ($v) => (int) $v)->all();
    }

    public function recompute(): void
    {
        $weights = self::compute(
            NewsFeedback::query()->get(['topic', 'keywords', 'value'])->map(fn ($f) => [
                'topic' => $f->topic, 'keywords' => $f->keywords ?? [], 'value' => $f->value,
            ])->all(),
            $this->settings(),
        );

        DB::transaction(function () use ($weights) {
            DB::table('adaptation_weights')->delete();
            $rows = [];
            foreach ($weights as $kind => $byKey) {
                foreach ($byKey as $key => $w) {
                    $rows[] = ['kind' => $kind, 'key' => $key, 'weight' => $w['weight'], 'likes' => $w['likes'], 'dislikes' => $w['dislikes']];
                }
            }
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('adaptation_weights')->insert($chunk);
            }
        });
    }

    /**
     * Чистая функция: лог отметок → веса тем и слов с ограничениями.
     *
     * @param  list<array{topic: string, keywords: list<string>, value: int}>  $feedback
     * @param  array<string, float>  $s
     * @return array{topic: array<string, array{weight: float, likes: int, dislikes: int}>, keyword: array<string, array{weight: float, likes: int, dislikes: int}>}
     */
    public static function compute(array $feedback, array $s): array
    {
        $out = ['topic' => [], 'keyword' => []];

        foreach ($feedback as $f) {
            $like = $f['value'] > 0;
            self::add($out['topic'], $f['topic'], $f['value'] * $s['topic_step'], $like);
            foreach (array_unique($f['keywords']) as $kw) {
                self::add($out['keyword'], $kw, $f['value'] * $s['keyword_step'], $like);
            }
        }

        foreach (['topic' => $s['topic_limit'], 'keyword' => $s['keyword_limit']] as $kind => $limit) {
            foreach ($out[$kind] as $key => $w) {
                $out[$kind][$key]['weight'] = round(max(-$limit, min($limit, $w['weight'])), 2);
            }
        }

        return $out;
    }

    private static function add(array &$bucket, string $key, float $delta, bool $like): void
    {
        $bucket[$key] ??= ['weight' => 0.0, 'likes' => 0, 'dislikes' => 0];
        $bucket[$key]['weight'] += $delta;
        $bucket[$key][$like ? 'likes' : 'dislikes']++;
    }

    /** @return array{topic: array<string, object>, keyword: array<string, object>} */
    public function weights(): array
    {
        $rows = DB::table('adaptation_weights')->get();

        return [
            'topic' => $rows->where('kind', 'topic')->keyBy('key')->all(),
            'keyword' => $rows->where('kind', 'keyword')->keyBy('key')->all(),
        ];
    }

    /**
     * Данные для панели «Адаптация» (L2, G3): веса, начальные параметры, последние отметки.
     *
     * @return array{settings: array<string, float>, topics: list<object>, keywords: list<object>, recent: \Illuminate\Support\Collection, total: int}
     */
    public function panel(): array
    {
        $weights = $this->weights();
        $byStrength = fn ($a, $b) => abs($b->weight) <=> abs($a->weight) ?: strcmp($a->key, $b->key);

        $topics = array_values($weights['topic']);
        usort($topics, $byStrength);
        $keywords = array_values(array_filter($weights['keyword'], fn ($w) => (float) $w->weight !== 0.0));
        usort($keywords, $byStrength);

        return [
            'settings' => $this->settings(),
            'topics' => $topics,
            'keywords' => array_slice($keywords, 0, 12),
            'keywordsTotal' => count($keywords),
            'recent' => NewsFeedback::query()->latest('updated_at')->latest('id')->limit(5)->get(),
            'total' => NewsFeedback::query()->count(),
        ];
    }

    /** Сбросить адаптацию. false — сбрасывать было нечего. Профиль, привычки, Таро и кубик не трогаются. */
    public function reset(): bool
    {
        return DB::transaction(function () {
            $had = NewsFeedback::query()->exists() || DB::table('adaptation_weights')->exists();
            NewsFeedback::query()->delete();
            DB::table('adaptation_weights')->delete();

            return $had;
        });
    }
}
