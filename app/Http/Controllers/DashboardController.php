<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Services\Calendar\CalendarMonth;
use App\Services\Calendar\SelectedDate;
use App\Services\Fun\DailyText;
use App\Services\Fun\DiceService;
use App\Services\Fun\TarotService;
use App\Services\Habits\HabitService;
use App\Services\News\AdaptationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, HabitService $habits, DailyText $texts, DiceService $dice, TarotService $tarot, AdaptationService $adaptation): View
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

        $profile = Profile::current();
        $sign = $profile?->zodiac();

        return view('dashboard', [
            'profile' => $profile,
            'sign' => $sign,
            'affirmation' => $texts->affirmation($selected->date),
            'horoscope' => $sign ? $texts->horoscope($selected->date, $sign['slug']) : null,
            'tarot' => $tarot->cardFor($selected->date),
            'rolls' => $dice->rollsFor($selected->date),
            'adaptation' => $adaptation->panel(),
            'selected' => $selected,
            'calendar' => $calendar,
            'habits' => $habits->forDay($selected->date, $selected->today),
        ]);
    }
}
