<?php

namespace App\Services\Calendar;

use Carbon\CarbonImmutable;

/**
 * Выбранный день страницы (D2): ?date=YYYY-MM-DD.
 *
 * Допустимый диапазон — [сегодня − 5 лет; сегодня + 1 год]. Кривая или далёкая дата
 * не роняет страницу: подставляется сегодня и выставляется предупреждение для флеш-сообщения.
 */
final readonly class SelectedDate
{
    public const YEARS_BACK = 5;

    public const YEARS_FORWARD = 1;

    private function __construct(
        public CarbonImmutable $date,
        public CarbonImmutable $today,
        public ?string $warning,
    ) {}

    public static function fromQuery(mixed $raw, ?CarbonImmutable $today = null): self
    {
        $today = ($today ?? CarbonImmutable::today())->startOfDay();

        if ($raw === null) {
            return new self($today, $today, null);
        }

        $date = self::parse($raw);
        if ($date === null) {
            return new self($today, $today, 'Некорректная дата в адресе — показан сегодняшний день.');
        }

        if ($date->lessThan(self::min($today)) || $date->greaterThan(self::max($today))) {
            return new self($today, $today, sprintf(
                'Дату можно выбрать с %s по %s — показан сегодняшний день.',
                self::min($today)->format('d.m.Y'), self::max($today)->format('d.m.Y'),
            ));
        }

        return new self($date, $today, null);
    }

    public static function parse(mixed $raw): ?CarbonImmutable
    {
        if (! is_string($raw) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $raw, $m)) {
            return null;
        }
        if (! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
    }

    public static function min(CarbonImmutable $today): CarbonImmutable
    {
        return $today->subYearsNoOverflow(self::YEARS_BACK);
    }

    public static function max(CarbonImmutable $today): CarbonImmutable
    {
        return $today->addYearsNoOverflow(self::YEARS_FORWARD);
    }

    public function isToday(): bool
    {
        return $this->date->equalTo($this->today);
    }

    /** Будущий день: только просмотр (D12–D14). */
    public function isFuture(): bool
    {
        return $this->date->greaterThan($this->today);
    }

    public function previous(): ?CarbonImmutable
    {
        $prev = $this->date->subDay();

        return $prev->lessThan(self::min($this->today)) ? null : $prev;
    }

    public function next(): ?CarbonImmutable
    {
        $next = $this->date->addDay();

        return $next->greaterThan(self::max($this->today)) ? null : $next;
    }

    public function key(): string
    {
        return $this->date->format('Y-m-d');
    }
}
