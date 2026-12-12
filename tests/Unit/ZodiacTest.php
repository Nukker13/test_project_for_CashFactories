<?php

namespace Tests\Unit;

use App\Services\Profile\Zodiac;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ZodiacTest extends TestCase
{
    /** Все 12 границ: последний день знака и первый день следующего. */
    #[DataProvider('boundaries')]
    public function test_boundaries(string $lastDay, string $before, string $firstDay, string $after): void
    {
        $zodiac = new Zodiac;

        $this->assertSame($before, $zodiac->signFor(CarbonImmutable::parse($lastDay))['slug'], $lastDay);
        $this->assertSame($after, $zodiac->signFor(CarbonImmutable::parse($firstDay))['slug'], $firstDay);
    }

    public static function boundaries(): array
    {
        return [
            ['2001-01-19', 'capricorn', '2001-01-20', 'aquarius'],
            ['2001-02-18', 'aquarius', '2001-02-19', 'pisces'],
            ['2001-03-20', 'pisces', '2001-03-21', 'aries'],
            ['2001-04-19', 'aries', '2001-04-20', 'taurus'],
            ['2001-05-20', 'taurus', '2001-05-21', 'gemini'],
            ['2001-06-20', 'gemini', '2001-06-21', 'cancer'],
            ['2001-07-22', 'cancer', '2001-07-23', 'leo'],
            ['2001-08-22', 'leo', '2001-08-23', 'virgo'],
            ['2001-09-22', 'virgo', '2001-09-23', 'libra'],
            ['2001-10-22', 'libra', '2001-10-23', 'scorpio'],
            ['2001-11-21', 'scorpio', '2001-11-22', 'sagittarius'],
            ['2001-12-21', 'sagittarius', '2001-12-22', 'capricorn'],
        ];
    }

    public function test_new_year_is_capricorn_and_leap_day_is_pisces(): void
    {
        $zodiac = new Zodiac;

        $this->assertSame('capricorn', $zodiac->signFor(CarbonImmutable::parse('2001-12-31'))['slug']);
        $this->assertSame('capricorn', $zodiac->signFor(CarbonImmutable::parse('2002-01-01'))['slug']);
        $this->assertSame('pisces', $zodiac->signFor(CarbonImmutable::parse('2000-02-29'))['slug']);
        $this->assertSame('Рыбы', $zodiac->signFor(CarbonImmutable::parse('2000-02-29'))['name']);
    }
}
