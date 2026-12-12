<?php

namespace App\Services\Fun;

use App\Models\DiceRoll;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Collection;
use Random\Randomizer;

/**
 * Виртуальный кубик D20 (D14): результат только после действия пользователя,
 * перебрасывать можно, каждый бросок логируется; «бросок дня» — первый за день.
 */
class DiceService
{
    public const SIDES = 20;

    public function __construct(private readonly Randomizer $random = new Randomizer) {}

    /** @throws DomainException для будущих дней */
    public function roll(CarbonImmutable $date, CarbonImmutable $today): DiceRoll
    {
        if ($date->greaterThan($today)) {
            throw new DomainException('Бросить кубик за будущий день нельзя — дождитесь этого дня.');
        }

        return DiceRoll::query()->create([
            'date' => $date->format('Y-m-d'),
            'value' => $this->random->getInt(1, self::SIDES),
            'rolled_at' => CarbonImmutable::now(),
        ]);
    }

    /** @return Collection<int, DiceRoll> броски за день, первый — «бросок дня» */
    public function rollsFor(CarbonImmutable $date): Collection
    {
        return DiceRoll::query()
            ->where('date', $date->format('Y-m-d'))
            ->orderBy('id')
            ->get();
    }
}
