<?php

namespace Tests\Unit;

use App\Services\Fun\DailyText;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class DailyTextTest extends TestCase
{
    private const SIGNS = ['aries', 'taurus', 'gemini', 'cancer', 'leo', 'virgo', 'libra', 'scorpio', 'sagittarius', 'capricorn', 'aquarius', 'pisces'];

    public function test_same_day_and_sign_give_same_text(): void
    {
        $day = CarbonImmutable::parse('2026-12-12');

        $this->assertSame((new DailyText)->horoscope($day, 'leo'), (new DailyText)->horoscope($day->setTime(23, 59), 'leo'));
        $this->assertSame((new DailyText)->affirmation($day), (new DailyText)->affirmation(CarbonImmutable::parse('2026-12-12 08:00', 'UTC')));
    }

    public function test_consecutive_days_do_not_repeat(): void
    {
        $t = new DailyText;
        $start = CarbonImmutable::parse('2026-12-20'); // через новый год

        foreach (self::SIGNS as $sign) {
            $texts = [];
            for ($i = 0; $i < 30; $i++) {
                $texts[] = $t->horoscope($start->addDays($i), $sign);
            }
            $this->assertCount(30, array_unique($texts), $sign);
        }

        $aff = [];
        for ($i = 0; $i < 60; $i++) {
            $aff[] = $t->affirmation($start->addDays($i));
        }
        $this->assertCount(60, array_unique($aff));
    }

    public function test_different_signs_differ_on_same_day(): void
    {
        $t = new DailyText;
        $day = CarbonImmutable::parse('2026-12-12');

        $texts = array_map(fn ($s) => $t->horoscope($day, $s), self::SIGNS);
        $this->assertCount(12, array_unique($texts));
        $this->assertStringContainsString('Совет дня:', $texts[0]);
    }

    public function test_unknown_sign_returns_null(): void
    {
        $this->assertNull((new DailyText)->horoscope(CarbonImmutable::parse('2026-12-12'), 'ophiuchus'));
    }
}
