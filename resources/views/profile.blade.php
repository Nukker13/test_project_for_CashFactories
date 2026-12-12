@extends('layouts.app')

@section('title', 'Профиль — Мой день')

@php
    // После ошибки валидации показываем введённое, а не сохранённое (интересы не теряются).
    $submitted = old('_form') === 'profile';
    $selected = $submitted ? (array) old('interests', []) : ($profile?->interests ?? []);
    // is_string: подменённый через DevTools массив birth_date[] не должен ронять страницу.
    $birth = $submitted ? (is_string(old('birth_date')) ? old('birth_date') : null) : $profile?->birth_date?->format('Y-m-d');
    $selected = array_filter($selected, 'is_string');
@endphp

@section('content')
    <section class="mx-auto max-w-2xl rounded-lg bg-white p-6 shadow-sm">
        <h1 class="font-serif text-2xl font-bold">{{ $profile ? 'Профиль' : 'Давайте познакомимся' }}</h1>
        <p class="mt-1 text-sm text-stone-600">
            Дата рождения нужна для возраста и знака зодиака, интересы — для подбора новостей.
            Данные хранятся только локально, в SQLite.
        </p>

        <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-6" novalidate>
            @csrf
            <input type="hidden" name="_form" value="profile">

            <div>
                <label for="birth_date" class="block font-medium">Дата рождения</label>
                <input type="date" id="birth_date" name="birth_date" value="{{ $birth }}"
                       min="{{ now()->subYears(91)->addDay()->format('Y-m-d') }}" max="{{ now()->subYears(18)->format('Y-m-d') }}"
                       @class(['mt-1 block w-full max-w-xs rounded-md border px-3 py-2', 'border-red-500' => $errors->has('birth_date'), 'border-stone-300' => ! $errors->has('birth_date')])
                       aria-describedby="birth_date_help @error('birth_date') birth_date_error @enderror"
                       @error('birth_date') aria-invalid="true" @enderror>
                <p id="birth_date_help" class="mt-1 text-xs text-stone-500">Возраст — от 18 до 90 лет.</p>
                @error('birth_date')
                    <p id="birth_date_error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <fieldset>
                <legend class="font-medium">Интересы</legend>
                <p class="text-xs text-stone-500">Темы с интересом поднимаются в подборке новостей. Можно не выбирать ничего.</p>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($topics as $slug => $name)
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border border-stone-200 px-3 py-2 hover:bg-stone-50 has-[:checked]:border-stone-900 has-[:checked]:bg-stone-100">
                            <input type="checkbox" name="interests[]" value="{{ $slug }}" @checked(in_array($slug, $selected, true))>
                            <span>{{ $name }}</span>
                        </label>
                    @endforeach
                </div>
                @if ($errors->has('interests') || $errors->has('interests.*'))
                    <p class="mt-1 text-sm font-medium text-red-700">{{ $errors->first('interests') ?: $errors->first('interests.*') }}</p>
                @endif
            </fieldset>

            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 font-medium text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-900 focus-visible:ring-offset-2">Сохранить</button>
                @if ($profile)
                    <a href="{{ route('dashboard') }}" class="text-sm text-stone-600 underline">Отмена</a>
                @endif
            </div>
        </form>
    </section>
@endsection
