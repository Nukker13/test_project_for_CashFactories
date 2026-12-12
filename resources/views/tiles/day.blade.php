{{-- Установка дня и гороскоп (F3): развлекательный контент из шаблонов, детерминирован по дате и знаку (D7). --}}
@php use App\Support\Ru; @endphp
<section aria-labelledby="day-title" class="rounded-lg border-t-4 border-violet-700 bg-white p-4 shadow-sm sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="day-title" class="font-serif text-xl font-bold">Настрой на {{ Ru::dayMonth($selected->date) }}</h2>
        @include('partials.fun-badge')
    </div>

    <figure class="mt-3 border-l-4 border-violet-300 pl-3">
        <figcaption class="text-xs uppercase tracking-wide text-stone-500">Установка дня</figcaption>
        <blockquote class="mt-1 font-serif text-lg italic">«{{ $affirmation }}»</blockquote>
    </figure>

    <div class="mt-4" x-data="{ open: {{ $horoscope ? 'false' : 'true' }} }">
        <div class="flex items-center justify-between gap-2">
            <h3 class="text-xs uppercase tracking-wide text-stone-500">
                Гороскоп @if ($sign) · {{ $sign['symbol'] }} {{ $sign['name'] }} @endif
            </h3>
            @if ($horoscope)
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="horoscope-text"
                        class="rounded-md border border-violet-300 px-2 py-1 text-xs font-medium text-violet-800 hover:bg-violet-50"
                        style="display: none" x-show="true">
                    <span x-text="open ? 'Свернуть' : 'Открыть гороскоп'">Открыть гороскоп</span>
                </button>
            @endif
        </div>
        @if ($horoscope)
            {{-- Без JS текст виден сразу; с Alpine — по кнопке «Открыть гороскоп». --}}
            <noscript><style>#horoscope-text { display: block !important; }</style></noscript>
            <p id="horoscope-text" x-show="open" x-cloak x-transition class="mt-2 text-stone-700">{{ $horoscope }}</p>
        @else
            <p class="mt-2 rounded-md border border-dashed border-stone-300 p-3 text-sm text-stone-600">
                Гороскоп зависит от знака зодиака. <a href="{{ route('profile.edit') }}" class="font-medium text-violet-800 underline">Укажите дату рождения</a> — и он появится.
            </p>
        @endif
    </div>

    <p class="mt-4 text-xs text-stone-500">Тексты собираются из шаблонов по дате и знаку — это не прогноз и не совет.</p>
</section>
