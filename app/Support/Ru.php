<?php

namespace App\Support;

use DateTimeInterface;

/** Русские склонения и форматы дат для интерфейса. */
final class Ru
{
    private const WEEKDAYS_SHORT = [1 => 'пн', 'вт', 'ср', 'чт', 'пт', 'сб', 'вс'];

    private const MONTHS_GENITIVE = [1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];

    private const MONTHS = [1 => 'январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'];

    /** plural(21, 'год', 'года', 'лет') → 'год'. */
    public static function plural(int $n, string $one, string $few, string $many): string
    {
        $n = abs($n);
        $mod10 = $n % 10;
        $mod100 = $n % 100;

        return match (true) {
            $mod10 === 1 && $mod100 !== 11 => $one,
            $mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14) => $few,
            default => $many,
        };
    }

    public static function age(int $years): string
    {
        return $years.' '.self::plural($years, 'год', 'года', 'лет');
    }

    /** «сб, 12 декабря 2026». */
    public static function dayLong(DateTimeInterface $date): string
    {
        return sprintf('%s, %d %s %s',
            self::WEEKDAYS_SHORT[(int) $date->format('N')],
            (int) $date->format('j'),
            self::MONTHS_GENITIVE[(int) $date->format('n')],
            $date->format('Y'),
        );
    }

    private const MONTHS_SHORT = [1 => 'янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];

    /** «ср, 30 дек» — для самых узких экранов. */
    public static function dayShort(DateTimeInterface $date): string
    {
        return sprintf('%s, %d %s', self::WEEKDAYS_SHORT[(int) $date->format('N')], (int) $date->format('j'), self::MONTHS_SHORT[(int) $date->format('n')]);
    }

    /** «сб, 12 декабря» — без года. */
    public static function dayWeekMonth(DateTimeInterface $date): string
    {
        return self::WEEKDAYS_SHORT[(int) $date->format('N')].', '.self::dayMonth($date);
    }

    /** «12 декабря». */
    public static function dayMonth(DateTimeInterface $date): string
    {
        return (int) $date->format('j').' '.self::MONTHS_GENITIVE[(int) $date->format('n')];
    }

    /** «декабрь 2026». */
    public static function month(DateTimeInterface $date): string
    {
        return self::MONTHS[(int) $date->format('n')].' '.$date->format('Y');
    }

    /** @return list<string> */
    public static function weekdaysShort(): array
    {
        return array_values(self::WEEKDAYS_SHORT);
    }
}
