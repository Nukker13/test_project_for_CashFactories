<?php

namespace App\Services\News;

/**
 * Ключевые слова новости для адаптации: слова от 4 букв, без стоп-слов,
 * грубый стемминг — обрезка до 6 символов («нейросети», «нейросетью» → «нейрос»).
 */
class KeywordExtractor
{
    public const STEM_LENGTH = 6;

    public const MAX_KEYWORDS = 8;

    private const STOP_WORDS = [
        'этот', 'этого', 'этой', 'этом', 'эти', 'этих', 'того', 'тому', 'было', 'была', 'были', 'будет', 'будут',
        'быть', 'есть', 'который', 'которая', 'которое', 'которые', 'которых', 'также', 'только', 'после', 'перед',
        'через', 'более', 'менее', 'очень', 'может', 'могут', 'стал', 'стала', 'стали', 'свой', 'своей', 'своих',
        'своим', 'всех', 'всего', 'весь', 'вся', 'когда', 'чтобы', 'если', 'даже', 'него', 'неё', 'ним', 'них',
        'один', 'одна', 'одно', 'двух', 'трех', 'трёх', 'года', 'году', 'годы', 'лет', 'дней', 'день', 'время',
        'заявил', 'заявила', 'заявили', 'рассказал', 'рассказала', 'рассказали', 'назвал', 'назвала', 'назвали',
        'сообщил', 'сообщила', 'сообщили', 'новый', 'новая', 'новое', 'новые', 'новых', 'новой', 'около', 'почти',
        'ещё', 'еще', 'уже', 'там', 'здесь', 'такой', 'такая', 'такие', 'между', 'против', 'из-за', 'ради',
        'with', 'from', 'that', 'this', 'have', 'will', 'your', 'about', 'into', 'over', 'what', 'when',
    ];

    /** @return list<string> */
    public function extract(string $text): array
    {
        preg_match_all('/[\p{L}][\p{L}\p{N}-]{3,}/u', mb_strtolower($text), $m);

        $stop = array_flip(array_map(fn ($w) => str_replace('ё', 'е', $w), self::STOP_WORDS));
        $stems = [];
        foreach ($m[0] as $word) {
            $word = trim(str_replace('ё', 'е', $word), '-');
            if (mb_strlen($word) < 4 || isset($stop[$word])) {
                continue;
            }
            $stems[$this->stem($word)] = true;
            if (count($stems) >= self::MAX_KEYWORDS) {
                break;
            }
        }

        return array_keys($stems);
    }

    public function stem(string $word): string
    {
        return mb_substr(mb_strtolower($word), 0, self::STEM_LENGTH);
    }
}
