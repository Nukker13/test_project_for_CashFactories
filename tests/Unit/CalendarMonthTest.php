<?php

namespace Tests\Unit;

use App\Services\Calendar\CalendarMonth;
use App\Services\Calendar\SelectedDate;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class CalendarMonthTest extends TestCase
{
    private function selected(string $date): SelectedDate
    {
        return SelectedDate::fromQuery($date, CarbonImmutable::parse('2026-12-12'));
    }

    public function test_grid_starts_on_monday_and_has_whole_weeks(): void
    {
        $c = CalendarMonth::build($this->selected('2026-12-12'));

        $this->assertSame('2026-11-30', $c->firstDay()->format('Y-m-d')); // понедельник
        $this->assertSame('2027-01-03', $c->lastDay()->format('Y-m-d')); // воскресенье
        foreach ($c->weeks as $week) {
            $this->assertCount(7, $week);
        }
    }

    public function test_six_week_month(): void
    {
        // Март 2026: 1-е — воскресенье, 31 день → 6 недель.
        $c = CalendarMonth::build($this->selected('2026-03-15'));

        $this->assertCount(6, $c->weeks);
    }

    public function test_four_week_february(): void
    {
        // Февраль 2027: 1-е — понедельник, 28 дней → ровно 4 недели.
        $c = CalendarMonth::build($this->selected('2026-12-12'), '2027-02');

        $this->assertCount(4, $c->weeks);
    }

    public function test_flags_and_checked_days(): void
    {
        $c = CalendarMonth::build($this->selected('2026-12-05'), null, ['2026-12-03' => true]);
        $days = array_merge(...$c->weeks);
        $byKey = array_column($days, null, 'key');

        $this->assertTrue($byKey['2026-12-05']['isSelected']);
        $this->assertTrue($byKey['2026-12-12']['isToday']);
        $this->assertTrue($byKey['2026-12-13']['isFuture']);
        $this->assertTrue($byKey['2026-12-03']['hasChecks']);
        $this->assertFalse($byKey['2026-12-04']['hasChecks']);
        $this->assertFalse($byKey['2026-11-30']['inMonth']);
    }

    public function test_month_param_keeps_selected_day_and_wraps_year(): void
    {
        $c = CalendarMonth::build($this->selected('2026-12-12'), '2027-01');

        $this->assertSame('2027-01', $c->month->format('Y-m'));
        $this->assertSame('2026-12', $c->prevMonth->format('Y-m'));
        $this->assertSame('2027-02', $c->nextMonth->format('Y-m'));
    }

    public function test_invalid_or_out_of_range_month_falls_back_to_selected_month(): void
    {
        foreach (['abc', '2026-13', '2026-00', '1900-01', '2999-01', ['x']] as $raw) {
            $this->assertSame('2026-12', CalendarMonth::build($this->selected('2026-12-12'), $raw)->month->format('Y-m'));
        }
    }

    public function test_navigation_stops_at_range_edges(): void
    {
        $first = CalendarMonth::build($this->selected('2021-12-12'));
        $last = CalendarMonth::build($this->selected('2027-12-12'));

        $this->assertNull($first->prevMonth);
        $this->assertNull($last->nextMonth);

        $days = array_column(array_merge(...$first->weeks), null, 'key');
        $this->assertFalse($days['2021-12-11']['selectable']);
        $this->assertTrue($days['2021-12-12']['selectable']);
    }
}
