<?php

namespace App\Services\Habits;

use App\Models\Habit;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class HabitService
{
    public const MAX_NAME_LENGTH = 100;

    public const HISTORY_DAYS = 7;

    /** Название для показа: без управляющих символов, крайних и повторных пробелов. */
    public function cleanName(string $name): string
    {
        // Управляющие символы и «невидимые пробелы» (U+200B, U+2060, U+FEFF) → пробел; ZWJ в эмодзи сохраняем.
        $name = preg_replace('/[\p{Cc}\x{200B}\x{2060}\x{FEFF}]+/u', ' ', $name) ?? '';

        return trim(preg_replace('/[\s\p{Z}]+/u', ' ', $name) ?? '');
    }

    /** Есть ли в названии хоть один видимый символ. */
    public function isBlank(string $name): bool
    {
        return preg_replace('/[\p{Cf}\p{Z}\s]+/u', '', $this->cleanName($name)) === '';
    }

    /** Ключ уникальности (D16): без учёта регистра и пробелов по краям. */
    public function normalize(string $name): string
    {
        // MB_CASE_FOLD — регистронезависимое сравнение; результат обрезаем до длины колонки.
        return mb_substr(mb_convert_case($this->cleanName($name), MB_CASE_FOLD), 0, self::MAX_NAME_LENGTH);
    }

    public function exists(string $name): bool
    {
        return Habit::query()->where('name_normalized', $this->normalize($name))->exists();
    }

    public function create(string $name): Habit
    {
        return Habit::query()->create([
            'name' => $this->cleanName($name),
            'name_normalized' => $this->normalize($name),
        ]);
    }

    /**
     * Поставить/снять отметку за день. Возвращает true, если день теперь отмечен.
     *
     * @throws DomainException для будущих дней (D12)
     */
    public function toggle(Habit $habit, CarbonImmutable $date, CarbonImmutable $today): bool
    {
        if ($date->greaterThan($today)) {
            throw new DomainException('Нельзя отметить заранее: отметка — это факт выполнения.');
        }

        $key = $date->format('Y-m-d');

        return DB::transaction(function () use ($habit, $key) {
            $deleted = $habit->checks()->where('date', $key)->delete();
            if ($deleted > 0) {
                return false;
            }

            // insertOrIgnore + UNIQUE(habit_id, date): повторный запрос не создаст дубль.
            DB::table('habit_checks')->insertOrIgnore([
                'habit_id' => $habit->id,
                'date' => $key,
                'created_at' => now(),
            ]);

            return true;
        });
    }

    /**
     * Привычки с данными для плитки на выбранный день.
     *
     * @return list<array{habit: Habit, checked: bool, streak: int, total: int, history: list<array{date: CarbonImmutable, checked: bool, isFuture: bool}>}>
     */
    public function forDay(CarbonImmutable $day, CarbonImmutable $today): array
    {
        /** @var Collection<int, Habit> $habits */
        $habits = Habit::query()->orderBy('created_at')->orderBy('id')->get();
        if ($habits->isEmpty()) {
            return [];
        }

        $dates = DB::table('habit_checks')
            ->whereIn('habit_id', $habits->modelKeys())
            ->where('date', '<=', $day->format('Y-m-d'))
            ->orderByDesc('date')
            ->get(['habit_id', 'date'])
            ->groupBy('habit_id')
            ->map(fn ($rows) => array_fill_keys($rows->pluck('date')->map(fn ($d) => substr((string) $d, 0, 10))->all(), true));

        $totals = DB::table('habit_checks')->selectRaw('habit_id, count(*) as c')->groupBy('habit_id')->pluck('c', 'habit_id');

        return $habits->map(function (Habit $habit) use ($dates, $totals, $day, $today) {
            $set = $dates->get($habit->id, []);
            $history = [];
            for ($i = self::HISTORY_DAYS - 1; $i >= 0; $i--) {
                $d = $day->subDays($i);
                $history[] = ['date' => $d, 'checked' => isset($set[$d->format('Y-m-d')]), 'isFuture' => $d->greaterThan($today)];
            }

            return [
                'habit' => $habit,
                'checked' => isset($set[$day->format('Y-m-d')]),
                'streak' => $this->streak($set, $day),
                'total' => (int) ($totals[$habit->id] ?? 0),
                'history' => $history,
            ];
        })->all();
    }

    /**
     * Серия: дни подряд с отметкой, заканчивающиеся выбранным днём.
     * Если выбранный день ещё не отмечен — серия считается до вчерашнего дня (она не прервана, пока день идёт).
     *
     * @param  array<string, true>  $checkedDates
     */
    public function streak(array $checkedDates, CarbonImmutable $day): int
    {
        $cursor = isset($checkedDates[$day->format('Y-m-d')]) ? $day : $day->subDay();
        $streak = 0;
        while (isset($checkedDates[$cursor->format('Y-m-d')])) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }

    /** @return array<string, true> дни с хотя бы одной отметкой в диапазоне (для точек календаря) */
    public function checkedDays(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return array_fill_keys(
            DB::table('habit_checks')
                ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
                ->distinct()
                ->pluck('date')
                ->map(fn ($d) => substr((string) $d, 0, 10))
                ->all(),
            true,
        );
    }
}
