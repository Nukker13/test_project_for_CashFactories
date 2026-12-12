<?php

namespace App\Http\Controllers;

use App\Services\News\AdaptationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdaptationController extends Controller
{
    public function reset(Request $request, AdaptationService $adaptation): RedirectResponse
    {
        $had = $adaptation->reset();
        $request->session()->put(NewsController::SHIFT_FLAG, true);

        return redirect()->to(route('dashboard').'#adaptation')->with('status', $had
            ? 'Адаптация сброшена: отметки и выученные веса удалены. Порядок новостей снова зависит только от интересов и свежести. Профиль и привычки не изменены.'
            : 'Сбрасывать нечего — адаптация уже в начальном состоянии.');
    }
}
