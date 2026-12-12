<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Rules\ValidBirthDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile', [
            'profile' => Profile::current(),
            'topics' => require app_path('Data/topics.php'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $topics = require app_path('Data/topics.php');

        $data = $request->validate([
            'birth_date' => ['required', new ValidBirthDate],
            'interests' => ['nullable', 'array'],
            'interests.*' => ['string', Rule::in(array_keys($topics))],
        ], [
            'birth_date.required' => 'Укажите дату рождения.',
            'interests.array' => 'Некорректный список интересов.',
            'interests.*' => 'Выберите интересы из списка.',
        ]);

        // Порядок как в справочнике, без дублей.
        $interests = array_values(array_intersect(array_keys($topics), $data['interests'] ?? []));

        $before = Profile::current();
        $isNew = $before === null;
        $interestsChanged = $isNew || $before->interests !== $interests;

        // Фиксированный id = 1: двойной сабмит не создаст вторую строку (D1).
        Profile::query()->updateOrCreate(['id' => 1], [
            'birth_date' => ValidBirthDate::parse($data['birth_date']),
            'interests' => $interests,
        ]);

        if ($interestsChanged) {
            $request->session()->put(NewsController::SHIFT_FLAG, true); // показать, как сдвинулась подборка (C2)
        }

        $message = match (true) {
            $isNew => 'Профиль сохранён. Подборка новостей настроена по вашим интересам.',
            $interestsChanged => 'Профиль сохранён. Интересы изменились — подборка новостей пересчитана.',
            default => 'Профиль сохранён.',
        };

        return redirect()->route('dashboard')->with('status', $message);
    }
}
