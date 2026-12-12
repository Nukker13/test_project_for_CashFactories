<?php

namespace App\Services\Calendar;

use Carbon\CarbonImmutable;

/**
 * Сетка месяца для виджета календаря: недели с понедельника, 4–6 строк.
 *
 * Показываемый месяц (?m=YYYY-MM) может отличаться от месяца выбранного дня —
 * так листание месяцев не сбрасывает выбранный день.
 */
final readonly class CalendarMonth
{
    /**
     * @param  list<list<array{date: CarbonImmutable, key: string, inMonth: bool, isToday: bool, isSelected: bool, isFuture: bool, hasChecks: bool, selectable: bool}>>  $weeks
     */
    private function __construct(
        public CarbonImmutable $month,
        public array $weeks,
        public ?CarbonImmutable $prevMonth,
        public ?CarbonImmutable $nextMonth,
    ) {}

    /**
     * @param  array<string, true>  $checkedDays  дни с отметками привычек: ['2026-12-01' => true]
     */
    public static function build(SelectedDate $selected, mixed $monthRaw = null, array $checkedDays = []): self
    {
        $today = $selected->today;
        $min = SelectedDate::min($today);
        $max = SelectedDate::max($today);

        $month = self::parseMonth($monthRaw) ?? $selected->date->startOfMonth();
        if ($month->lessThan($min->startOfMonth()) || $month->greaterThan($max->startOfMonth())) {
            $month = $selected->date->startOfMonth();
        }

        $start = $month->startOfWeek(CarbonImmutable::MONDAY);
        $end = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay();

        $weeks = [];
        for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            $key = $day->format('Y-m-d');
            $weeks[intdiv((int) $start->diffInDays($day), 7)][] = [
                'date' => $day,
                'key' => $key,
                'inMonth' => $day->month === $month->month,
                'isToday' => $day->equalTo($today),
                'isSelected' => $day->equalTo($selected->date),
                'isFuture' => $day->greaterThan($today),
                'hasChecks' => isset($checkedDays[$key]),
                'selectable' => $day->greaterThanOrEqualTo($min) && $day->lessThanOrEqualTo($max),
            ];
        }

        $prev = $month->subMonth();
        $next = $month->addMonth();

        return new self(
            $month,
            $weeks,
            $prev->greaterThanOrEqualTo($min->startOfMonth()) ? $prev : null,
            $next->lessThanOrEqualTo($max->startOfMonth()) ? $next : null,
        );
    }

    public static function parseMonth(mixed $raw): ?CarbonImmutable
    {
        if (! is_string($raw) || ! preg_match('/^(\d{4})-(\d{2})$/D', $raw, $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
            return null;
        }

        return CarbonImmutable::create((int) $m[1], (int) $m[2], 1)->startOfDay();
    }

    public function firstDay(): CarbonImmutable
    {
        return $this->weeks[0][0]['date'];
    }

    public function lastDay(): CarbonImmutable
    {
        $lastWeek = $this->weeks[array_key_last($this->weeks)];

        return $lastWeek[array_key_last($lastWeek)]['date'];
    }
}
