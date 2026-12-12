<?php

namespace App\Rules;

use App\Services\Profile\AgeCalculator;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Дата рождения: строго ГГГГ-ММ-ДД, существующая дата, не в будущем, возраст 18–90 лет включительно (D4).
 */
class ValidBirthDate implements ValidationRule
{
    public const MIN_AGE = 18;

    public const MAX_AGE = 90;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $date = self::parse($value);
        if ($date === null) {
            $fail('Введите существующую дату в формате ДД.ММ.ГГГГ.');

            return;
        }

        $today = CarbonImmutable::today();
        if ($date->greaterThan($today)) {
            $fail('Дата рождения не может быть в будущем.');

            return;
        }

        $age = app(AgeCalculator::class)->age($date, $today);
        if ($age < self::MIN_AGE || $age > self::MAX_AGE) {
            $fail(sprintf(
                'Возраст должен быть от %d до %d лет, а по этой дате выходит %d.',
                self::MIN_AGE, self::MAX_AGE, $age,
            ));
        }
    }

    /** Строгий разбор Y-m-d: 2026-02-30, 2026-4-1, мусор → null. */
    public static function parse(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }

        [$y, $m, $d] = array_map('intval', explode('-', $value));
        if (! checkdate($m, $d, $y)) {
            return null;
        }

        return CarbonImmutable::create($y, $m, $d)->startOfDay();
    }
}
