<?php

namespace App\Services\Fun;

use DateTimeImmutable;
use DateTimeInterface;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Установка дня и гороскоп — развлекательный контент (D7), без LLM.
 *
 * Детерминированно: для каждой части шаблона строится фиксированная перестановка
 * (Randomizer с Mt19937 и seed = crc32 от знака/части), а номер дня выбирает позицию в ней.
 * Итог: тот же день и знак → тот же текст после перезагрузки; соседние дни не повторяются
 * в пределах длины списка (30–60 дней).
 */
class DailyText
{
    /** @var array{affirmations: list<string>, horoscope: array{signs: array<string, list<string>>, focus: list<string>, relations: list<string>, advice: list<string>}} */
    private array $data;

    public function __construct()
    {
        $this->data = require app_path('Data/daily.php');
    }

    public function affirmation(DateTimeInterface $date): string
    {
        return $this->pick($this->data['affirmations'], 'affirmation', $date);
    }

    public function horoscope(DateTimeInterface $date, string $sign): ?string
    {
        $h = $this->data['horoscope'];
        if (! isset($h['signs'][$sign])) {
            return null;
        }

        return implode(' ', [
            $this->pick($h['signs'][$sign], "intro|{$sign}", $date),
            $this->pick($h['focus'], "focus|{$sign}", $date),
            $this->pick($h['relations'], "relations|{$sign}", $date),
            $this->pick($h['advice'], "advice|{$sign}", $date),
        ]);
    }

    /** @param list<string> $items */
    private function pick(array $items, string $salt, DateTimeInterface $date): string
    {
        $order = (new Randomizer(new Mt19937(crc32($salt))))->shuffleArray(array_keys($items));

        return $items[$order[$this->dayNumber($date) % count($order)]];
    }

    /** Номер дня от 1970-01-01 по календарной дате (не зависит от часового пояса). */
    private function dayNumber(DateTimeInterface $date): int
    {
        $utc = new DateTimeImmutable($date->format('Y-m-d').' 00:00:00 UTC');

        return intdiv($utc->getTimestamp(), 86400);
    }
}
