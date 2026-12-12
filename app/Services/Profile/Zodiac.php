<?php

namespace App\Services\Profile;

use DateTimeInterface;

/** Тропический зодиак по таблице границ (дата начала знака включительно). */
class Zodiac
{
    /** Знаки в порядке года: [slug, название, символ, месяц начала, день начала]. */
    private const SIGNS = [
        ['capricorn', 'Козерог', '♑', 1, 1],
        ['aquarius', 'Водолей', '♒', 1, 20],
        ['pisces', 'Рыбы', '♓', 2, 19],
        ['aries', 'Овен', '♈', 3, 21],
        ['taurus', 'Телец', '♉', 4, 20],
        ['gemini', 'Близнецы', '♊', 5, 21],
        ['cancer', 'Рак', '♋', 6, 21],
        ['leo', 'Лев', '♌', 7, 23],
        ['virgo', 'Дева', '♍', 8, 23],
        ['libra', 'Весы', '♎', 9, 23],
        ['scorpio', 'Скорпион', '♏', 10, 23],
        ['sagittarius', 'Стрелец', '♐', 11, 22],
        ['capricorn', 'Козерог', '♑', 12, 22],
    ];

    /** @return array{slug: string, name: string, symbol: string} */
    public function signFor(DateTimeInterface $date): array
    {
        $md = (int) $date->format('n') * 100 + (int) $date->format('j');

        $found = self::SIGNS[0];
        foreach (self::SIGNS as $sign) {
            if ($md >= $sign[3] * 100 + $sign[4]) {
                $found = $sign;
            }
        }

        return ['slug' => $found[0], 'name' => $found[1], 'symbol' => $found[2]];
    }
}
