<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use App\Services\Calendar\SelectedDate;
use App\Services\Habits\HabitService;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HabitController extends Controller
{
    public function __construct(private readonly HabitService $habits) {}

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => [
                'bail', 'required', 'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $clean = $this->habits->cleanName($value);
                    if ($this->habits->isBlank($clean)) {
                        $fail('Введите название привычки.');
                    } elseif (mb_strlen($clean) > HabitService::MAX_NAME_LENGTH) {
                        $fail('Название — не длиннее '.HabitService::MAX_NAME_LENGTH.' символов.');
                    } elseif ($this->habits->exists($clean)) {
                        $fail('Такая привычка уже есть.');
                    }
                },
            ],
        ], [
            'name.required' => 'Введите название привычки.',
            'name.string' => 'Введите название привычки.',
        ]);

        try {
            $habit = $this->habits->create($request->string('name'));
        } catch (UniqueConstraintViolationException) {
            // Двойной сабмит / две вкладки: вторая вставка упирается в UNIQUE(name_normalized).
            return $this->back($request)->withErrors(['name' => 'Такая привычка уже есть.'])->withInput();
        }

        return $this->back($request)->with('status', "Привычка «{$habit->name}» добавлена.");
    }

    public function toggle(Request $request, int $habit): RedirectResponse
    {
        $habit = Habit::query()->find($habit);
        if ($habit === null) {
            return $this->gone($request);
        }

        // Дата обязательна: пустое/отсутствующее значение не должно молча означать «сегодня».
        $selected = SelectedDate::fromQuery($request->input('date') ?? '');
        if ($selected->warning) {
            return $this->back($request)->with('error', 'Не удалось определить день отметки. Выберите день в календаре.');
        }

        try {
            $checked = $this->habits->toggle($habit, $selected->date, $selected->today);
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                abort(422, $e->getMessage());
            }

            return $this->back($request)->with('error', $e->getMessage());
        }

        $day = \App\Support\Ru::dayMonth($selected->date);

        return $this->back($request)->with('status', $checked
            ? "«{$habit->name}» — отмечено за {$day}."
            : "Отметка «{$habit->name}» за {$day} снята.");
    }

    public function destroy(Request $request, int $habit): RedirectResponse
    {
        $habit = Habit::query()->find($habit);
        if ($habit === null) {
            return $this->gone($request);
        }

        $habit->delete(); // отметки удаляются каскадом

        return $this->back($request)->with('status', "Привычка «{$habit->name}» и её история удалены.");
    }

    /** Устаревшая вкладка: привычку уже удалили в другой. */
    private function gone(Request $request): RedirectResponse
    {
        return $this->back($request)->with('error', 'Эта привычка уже удалена — список обновлён.');
    }

    /** Назад на тот же выбранный день, к плитке привычек. */
    private function back(Request $request): RedirectResponse
    {
        $date = SelectedDate::parse($request->input('date'));

        return redirect()->to(route('dashboard', $date ? ['date' => $date->format('Y-m-d')] : []).'#habits');
    }
}
