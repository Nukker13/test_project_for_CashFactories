<?php

namespace Tests\Unit;

use App\Services\Habits\HabitService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class HabitStreakTest extends TestCase
{
    private function streak(array $dates, string $day): int
    {
        return (new HabitService)->streak(array_fill_keys($dates, true), CarbonImmutable::parse($day));
    }

    public function test_streak_counts_consecutive_days_ending_on_selected_day(): void
    {
        $this->assertSame(3, $this->streak(['2026-12-10', '2026-12-11', '2026-12-12'], '2026-12-12'));
        $this->assertSame(1, $this->streak(['2026-12-10', '2026-12-12'], '2026-12-12'));
        $this->assertSame(0, $this->streak([], '2026-12-12'));
    }

    public function test_unchecked_selected_day_does_not_break_streak_yet(): void
    {
        $this->assertSame(2, $this->streak(['2026-12-10', '2026-12-11'], '2026-12-12'));
        $this->assertSame(0, $this->streak(['2026-12-10'], '2026-12-12'));
    }

    public function test_streak_crosses_month_and_year(): void
    {
        $this->assertSame(4, $this->streak(['2025-12-30', '2025-12-31', '2026-01-01', '2026-01-02'], '2026-01-02'));
        $this->assertSame(3, $this->streak(['2024-02-28', '2024-02-29', '2024-03-01'], '2024-03-01'));
    }

    public function test_name_normalization(): void
    {
        $s = new HabitService;

        $this->assertSame('зарядка утром', $s->normalize("  ЗАРЯДКА \t утром \n"));
        $this->assertSame('Зарядка утром', $s->cleanName("  Зарядка \x00\x07 утром "));
        $this->assertSame('', $s->cleanName("   \t "));
        $this->assertSame('🏃 бег', $s->normalize(' 🏃 Бег '));
    }
}
