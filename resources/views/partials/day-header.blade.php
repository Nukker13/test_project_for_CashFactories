{{-- «Выбран день: …» со стрелками на соседние дни. На узком экране — sticky-полоса, по тапу раскрывает календарь. --}}
@php use App\Support\Ru; @endphp
<div class="sticky top-0 z-20 -mx-4 mb-4 border-b border-stone-200 bg-stone-100/95 px-4 py-2 backdrop-blur lg:static lg:mx-0 lg:border-0 lg:bg-transparent lg:px-0 lg:py-0 lg:backdrop-blur-none">
    <div class="flex items-center gap-2">
        @if ($prev = $selected->previous())
            <a href="{{ route('dashboard', ['date' => $prev->format('Y-m-d')]) }}" class="rounded-md border border-stone-300 bg-white px-2.5 py-1.5 hover:bg-stone-50 sm:px-3" aria-label="Предыдущий день: {{ Ru::dayLong($prev) }}">←</a>
        @endif

        <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-x-1.5 text-xs uppercase tracking-wide text-stone-500">
                Выбран день
                @if ($selected->isToday())
                    <span class="rounded bg-red-700 px-1.5 font-medium normal-case tracking-normal text-white">сегодня</span>
                @elseif ($selected->isFuture())
                    <span class="rounded bg-stone-300 px-1.5 font-medium normal-case tracking-normal text-stone-700">будущее<span class="hidden sm:inline"> — только просмотр</span></span>
                @endif
            </p>
            <p class="truncate font-serif text-lg font-bold sm:text-xl">
                <span class="min-[400px]:hidden">{{ Ru::dayShort($selected->date) }}</span><span class="hidden min-[400px]:inline">{{ Ru::dayWeekMonth($selected->date) }}</span><span class="hidden sm:inline"> {{ $selected->date->format('Y') }}</span>
            </p>
        </div>

        @if ($next = $selected->next())
            <a href="{{ route('dashboard', ['date' => $next->format('Y-m-d')]) }}" class="rounded-md border border-stone-300 bg-white px-2.5 py-1.5 hover:bg-stone-50 sm:px-3" aria-label="Следующий день: {{ Ru::dayLong($next) }}">→</a>
        @endif
        @unless ($selected->isToday())
            <a href="{{ route('dashboard') }}" class="rounded-md bg-stone-900 px-2 py-1.5 text-sm font-medium text-white hover:bg-stone-700 sm:px-3" aria-label="Вернуться к сегодняшнему дню"><span aria-hidden="true" class="text-base leading-none sm:hidden">⟲</span><span class="hidden sm:inline">Сегодня</span></a>
        @endunless
        <button type="button" class="rounded-md border border-stone-300 bg-white px-2.5 py-1.5 sm:px-3 lg:hidden" x-on:click="calendarOpen = ! calendarOpen" x-bind:aria-expanded="calendarOpen" aria-controls="calendar-panel">
            <span aria-hidden="true">📅</span><span class="sr-only">Календарь</span>
        </button>
    </div>
</div>
