<?php

namespace App\Http\Controllers;

use App\Services\Calendar\SelectedDate;
use App\Services\Fun\DiceService;
use App\Services\Fun\TarotService;
use App\Support\Ru;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FunController extends Controller
{
    public function roll(Request $request, DiceService $dice): RedirectResponse
    {
        $selected = SelectedDate::fromQuery($request->input('date') ?? '');
        if ($selected->warning) {
            return $this->back($selected, '#dice')->with('error', 'Не удалось определить день. Выберите день в календаре.');
        }

        try {
            $roll = $dice->roll($selected->date, $selected->today);
        } catch (DomainException $e) {
            return $this->back($selected, '#dice')->with('error', $e->getMessage());
        }

        return $this->back($selected, '#dice')
            ->with('status', "Кубик брошен: выпало {$roll->value} (за ".Ru::dayMonth($selected->date).').')
            ->with('rolled', true);
    }

    public function draw(Request $request, TarotService $tarot): RedirectResponse
    {
        $selected = SelectedDate::fromQuery($request->input('date') ?? '');
        if ($selected->warning) {
            return $this->back($selected, '#tarot')->with('error', 'Не удалось определить день. Выберите день в календаре.');
        }

        try {
            ['created' => $created] = $tarot->draw($selected->date, $selected->today);
        } catch (DomainException $e) {
            return $this->back($selected, '#tarot')->with('error', $e->getMessage());
        }

        $card = $tarot->cardFor($selected->date);
        $day = Ru::dayMonth($selected->date);

        return $this->back($selected, '#tarot')
            ->with('status', $created
                ? "Ваша карта на {$day}: «{$card['name']}»".($card['reversed'] ? ' (перевёрнутая).' : '.')
                : "Карта на {$day} уже вытянута — она закреплена за этим днём.")
            ->with('drawn', $created);
    }

    private function back(SelectedDate $selected, string $anchor): RedirectResponse
    {
        $params = $selected->warning ? [] : ['date' => $selected->key()];

        return redirect()->to(route('dashboard', $params).$anchor);
    }
}
