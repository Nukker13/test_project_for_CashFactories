<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Services\Calendar\CalendarMonth;
use App\Services\Calendar\SelectedDate;
use App\Services\Habits\HabitService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, HabitService $habits): View
    {
        // ?date= (пусто) middleware превращает в null — отличаем его от отсутствующего параметра.
        $rawDate = $request->query->has('date') ? ($request->query('date') ?? '') : null;
        $selected = SelectedDate::fromQuery($rawDate);
        // Сначала сетка (чтобы узнать видимый диапазон дней), затем она же с точками отметок.
        $calendar = CalendarMonth::build($selected, $request->query('m'));
        $calendar = CalendarMonth::build($selected, $request->query('m'), $habits->checkedDays($calendar->firstDay(), $calendar->lastDay()));

        if ($selected->warning) {
            // Сразу в текущий запрос: предупреждение о кривой дате в адресе.
            session()->now('warning', $selected->warning);
        }

        return view('dashboard', [
            'profile' => Profile::current(),
            'selected' => $selected,
            'calendar' => $calendar,
            'habits' => $habits->forDay($selected->date, $selected->today),
        ]);
    }
}
