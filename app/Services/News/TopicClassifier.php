<?php

namespace App\Services\News;

/**
 * Тема новости: маппинг <category> (для лент с рубриками) → тема источника → ключевые слова заголовка → «Общее».
 */
class TopicClassifier
{
    public const GENERAL = 'general';

    /** Корни слов по темам — запасной вариант для общих лент без понятной рубрики. */
    private const KEYWORDS = [
        'tech' => ['смартфон', 'iphone', 'android', 'нейросет', 'искусственн', 'программ', 'процессор', 'видеокарт', 'гаджет', 'интернет', 'кибер', 'хакер', 'приложени', 'google', 'apple', 'microsoft', 'яндекс', 'openai', 'чатбот', 'робот'],
        'science' => ['учёные', 'ученые', 'исследовани', 'космос', 'космическ', 'наса', 'nasa', 'роскосмос', 'астроном', 'физик', 'биолог', 'генетик', 'археолог', 'вакцин', 'телескоп', 'планет'],
        'economy' => ['рубл', 'доллар', 'евро', 'нефт', 'банк', 'ставк', 'инфляци', 'бирж', 'акци', 'экономик', 'бюджет', 'налог', 'цены', 'кредит', 'ипотек'],
        'sport' => ['футбол', 'хоккей', 'теннис', 'матч', 'чемпионат', 'олимпи', 'турнир', 'сборн', 'тренер', 'биатлон', 'баскетбол', 'боксер', 'боксёр'],
        'games' => ['игра ', 'игры', 'геймер', 'playstation', 'xbox', 'nintendo', 'steam', 'видеоигр'],
        'culture' => ['фильм', 'кино', 'сериал', 'актер', 'актёр', 'актрис', 'режиссер', 'режиссёр', 'музык', 'певиц', 'певец', 'театр', 'выставк', 'концерт', 'премьер'],
        'politics' => ['президент', 'путин', 'госдум', 'министр', 'правительств', 'выбор', 'депутат', 'санкци', 'переговор', 'кремл', 'сенатор', 'парламент'],
        'incidents' => ['пожар', 'дтп', 'авари', 'погиб', 'задержа', 'убийств', 'взрыв', 'суд ', 'арест', 'мошенник', 'землетрясени', 'крушени'],
    ];

    /** @var array<string, array<string, ?string>> */
    private array $categoryMap;

    public function __construct()
    {
        $this->categoryMap = require app_path('Data/category_map.php');
    }

    /** @param list<string> $categories */
    public function classify(string $sourceSlug, ?string $sourceTopic, array $categories, string $title): string
    {
        foreach ($categories as $category) {
            $topic = $this->categoryMap[$sourceSlug][mb_strtolower(trim($category))] ?? null;
            if ($topic !== null) {
                return $topic;
            }
        }

        if ($sourceTopic !== null) {
            return $sourceTopic;
        }

        $title = ' '.mb_strtolower($title).' ';
        foreach (self::KEYWORDS as $topic => $roots) {
            foreach ($roots as $root) {
                if (str_contains($title, $root)) {
                    return $topic;
                }
            }
        }

        return self::GENERAL;
    }
}
