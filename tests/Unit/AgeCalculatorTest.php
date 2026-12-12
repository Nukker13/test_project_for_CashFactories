<?php

namespace Tests\Unit;

use App\Services\Profile\AgeCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AgeCalculatorTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_age(string $birth, string $on, int $expected): void
    {
        $age = (new AgeCalculator)->age(CarbonImmutable::parse($birth), CarbonImmutable::parse($on));

        $this->assertSame($expected, $age);
    }

    public static function cases(): array
    {
        return [
            'birthday today' => ['2008-12-12', '2026-12-12', 18],
            'birthday tomorrow' => ['2008-12-13', '2026-12-12', 17],
            'birthday yesterday' => ['2008-12-11', '2026-12-12', 18],
            'newborn' => ['2026-12-12', '2026-12-12', 0],
            // D17: 29.02 в невисокосный год → день рождения 28.02.
            'feb29 on feb27 non-leap' => ['2000-02-29', '2027-02-27', 26],
            'feb29 on feb28 non-leap' => ['2000-02-29', '2027-02-28', 27],
            'feb29 on mar1 non-leap' => ['2000-02-29', '2027-03-01', 27],
            'feb29 on feb28 leap year' => ['2000-02-29', '2028-02-28', 27],
            'feb29 on feb29 leap year' => ['2000-02-29', '2028-02-29', 28],
            'feb29 turns 18 on feb28' => ['2008-02-29', '2026-02-28', 18],
            'feb29 still 17 on feb27' => ['2008-02-29', '2026-02-27', 17],
            'dec31 to jan1' => ['2000-12-31', '2026-01-01', 25],
            'ninety exactly' => ['1936-12-12', '2026-12-12', 90],
            'ninety last day' => ['1935-12-13', '2026-12-12', 90],
            'ninety one' => ['1935-12-12', '2026-12-12', 91],
        ];
    }
}
