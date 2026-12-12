<?php

namespace Tests\Unit;

use App\Services\Calendar\SelectedDate;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SelectedDateTest extends TestCase
{
    private CarbonImmutable $today;

    protected function setUp(): void
    {
        $this->today = CarbonImmutable::parse('2026-12-12');
    }

    public function test_missing_date_is_today_without_warning(): void
    {
        $s = SelectedDate::fromQuery(null, $this->today);

        $this->assertSame('2026-12-12', $s->key());
        $this->assertNull($s->warning);
        $this->assertTrue($s->isToday());
        $this->assertFalse($s->isFuture());
    }

    #[DataProvider('invalid')]
    public function test_invalid_date_falls_back_to_today_with_warning(mixed $raw): void
    {
        $s = SelectedDate::fromQuery($raw, $this->today);

        $this->assertSame('2026-12-12', $s->key());
        $this->assertNotNull($s->warning);
    }

    public static function invalid(): array
    {
        return [
            'empty' => [''], 'month 13' => ['2026-13-45'], 'abc' => ['abc'], 'feb 30' => ['2026-02-30'],
            'feb 29 non-leap' => ['2026-02-29'], 'array' => [['2026-12-01']], 'no padding' => ['2026-1-1'],
            'far past' => ['1900-01-01'], 'far future' => ['2999-12-31'], 'just before range' => ['2021-12-11'],
            'just after range' => ['2027-12-13'], 'trailing garbage' => ['2026-12-01x'], 'trailing newline' => ["2026-12-01\n"],
        ];
    }

    public function test_range_edges_are_allowed(): void
    {
        $min = SelectedDate::fromQuery('2021-12-12', $this->today);
        $max = SelectedDate::fromQuery('2027-12-12', $this->today);

        $this->assertNull($min->warning);
        $this->assertNull($min->previous());
        $this->assertNull($max->warning);
        $this->assertNull($max->next());
        $this->assertTrue($max->isFuture());
    }

    public function test_neighbours_cross_month_and_year(): void
    {
        $s = SelectedDate::fromQuery('2026-01-01', $this->today);
        $this->assertSame('2025-12-31', $s->previous()->format('Y-m-d'));

        $s = SelectedDate::fromQuery('2024-02-28', $this->today);
        $this->assertSame('2024-02-29', $s->next()->format('Y-m-d'));

        $s = SelectedDate::fromQuery('2026-02-28', $this->today);
        $this->assertSame('2026-03-01', $s->next()->format('Y-m-d'));
    }

    public function test_range_on_leap_day_does_not_overflow(): void
    {
        $leap = CarbonImmutable::parse('2028-02-29');

        $this->assertSame('2023-02-28', SelectedDate::min($leap)->format('Y-m-d'));
        $this->assertSame('2029-02-28', SelectedDate::max($leap)->format('Y-m-d'));
    }
}
