<?php

namespace App\Services\Profile;

use DateTimeInterface;

/**
 * Полных лет на дату.
 *
 * Своя функция вместо DateTime::diff: для рождённых 29 февраля в невисокосный год
 * день рождения считается наступившим 28 февраля (D17, по аналогии с ГК РФ ст. 192 п. 3),
 * а diff/Carbon фактически сдвигают его на 1 марта.
 */
class AgeCalculator
{
    public function age(DateTimeInterface $birth, DateTimeInterface $on): int
    {
        $onYear = (int) $on->format('Y');
        $years = $onYear - (int) $birth->format('Y');

        $birthMonth = (int) $birth->format('n');
        $birthDay = (int) $birth->format('j');
        if ($birthMonth === 2 && $birthDay === 29 && ! $this->isLeap($onYear)) {
            $birthDay = 28;
        }

        $onMonth = (int) $on->format('n');
        $onDay = (int) $on->format('j');
        if ($onMonth < $birthMonth || ($onMonth === $birthMonth && $onDay < $birthDay)) {
            $years--;
        }

        return $years;
    }

    private function isLeap(int $year): bool
    {
        return ($year % 4 === 0 && $year % 100 !== 0) || $year % 400 === 0;
    }
}
