@extends('layouts.app')

@section('header-extra')
    @if ($profile)
        <a href="{{ route('profile.edit') }}" class="text-sm text-stone-600 hover:text-stone-900">
            {{ $sign['symbol'] }} {{ $sign['name'] }} · {{ \App\Support\Ru::age($profile->age()) }} · <span class="underline">профиль</span>
        </a>
    @endif
@endsection

@section('content')
    @unless ($profile)
        <section class="mb-6 rounded-lg border-2 border-dashed border-stone-400 bg-white p-6">
            <h1 class="font-serif text-xl font-bold">Добро пожаловать!</h1>
            <p class="mt-2 text-stone-600">Укажите дату рождения и интересы — появятся возраст, знак зодиака, гороскоп и персональная подборка новостей.</p>
            <a href="{{ route('profile.edit') }}" class="mt-4 inline-block rounded-md bg-stone-900 px-4 py-2 font-medium text-white hover:bg-stone-700">Заполнить профиль</a>
        </section>
    @endunless

    {{-- Без JS календарь раскрыт всегда; с Alpine на узком экране сворачивается в полосу (при листании месяцев остаётся открытым). --}}
    {{-- Широкий экран: слева календарь и панель адаптации, справа плитки. Узкий: шапка дня, календарь (свёрнут), плитки, адаптация. --}}
    <div x-data="{ calendarOpen: {{ request()->has('m') ? 'true' : 'false' }} }" class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[320px_minmax(0,1fr)] lg:grid-rows-[auto_auto_1fr]">
        <div class="lg:col-start-2">
            @include('partials.day-header')
        </div>

        <aside id="calendar-panel" class="space-y-6 lg:col-start-1 lg:row-span-2 lg:row-start-1"
               x-bind:class="calendarOpen ? '' : 'max-lg:hidden'">
            @include('tiles.calendar')
        </aside>

        <div class="min-w-0 space-y-6 lg:col-start-2 lg:row-span-2 lg:row-start-2">
            <div class="grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-2">
                @include('tiles.habits')
                @include('tiles.day')
                @include('tiles.tarot')
                @include('tiles.dice')
            </div>
            @include('tiles.news')
        </div>

        <div class="lg:col-start-1 lg:row-start-3">
            @include('partials.adaptation-panel')
        </div>
    </div>
@endsection
