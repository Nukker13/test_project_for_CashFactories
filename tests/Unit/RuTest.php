<?php

namespace Tests\Unit;

use App\Support\Ru;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class RuTest extends TestCase
{
    public function test_age_plural(): void
    {
        $expected = [1 => '1 год', 2 => '2 года', 5 => '5 лет', 11 => '11 лет', 12 => '12 лет', 14 => '14 лет',
            18 => '18 лет', 21 => '21 год', 22 => '22 года', 25 => '25 лет', 31 => '31 год', 44 => '44 года',
            90 => '90 лет', 101 => '101 год', 111 => '111 лет', 112 => '112 лет'];

        foreach ($expected as $n => $text) {
            $this->assertSame($text, Ru::age($n), (string) $n);
        }
    }

    public function test_dates(): void
    {
        $d = CarbonImmutable::parse('2026-12-12');

        $this->assertSame('сб, 12 декабря 2026', Ru::dayLong($d));
        $this->assertSame('12 декабря', Ru::dayMonth($d));
        $this->assertSame('декабрь 2026', Ru::month($d));
        $this->assertSame('ср, 30 сен', Ru::dayShort(CarbonImmutable::parse('2026-09-30')));
    }
}
