{{-- «Выбран день: …» со стрелками на соседние дни. На узком экране — sticky-полоса, по тапу раскрывает календарь. --}}
@php use App\Support\Ru; @endphp
<div class="sticky top-0 z-20 -mx-4 mb-4 border-b border-stone-200 bg-stone-100/95 px-4 py-2 backdrop-blur lg:static lg:mx-0 lg:border-0 lg:bg-transparent lg:px-0 lg:py-0 lg:backdrop-blur-none">
    <div class="flex items-center gap-2">
        @if ($prev = $selected->previous())
            <a href="{{ route('dashboard', ['date' => $prev->format('Y-m-d')]) }}" class="rounded-md border border-stone-300 bg-white px-3 py-1.5 hover:bg-stone-50" aria-label="Предыдущий день: {{ Ru::dayLong($prev) }}">←</a>
        @endif

        <div class="min-w-0 flex-1">
            <p class="text-xs uppercase tracking-wide text-stone-500">Выбран день</p>
            <p class="truncate font-serif text-lg font-bold sm:text-xl">
                {{ Ru::dayLong($selected->date) }}
                @if ($selected->isToday())
                    <span class="ml-1 rounded bg-red-700 px-1.5 py-0.5 align-middle font-sans text-xs font-medium text-white">сегодня</span>
                @elseif ($selected->isFuture())
                    <span class="ml-1 rounded bg-stone-300 px-1.5 py-0.5 align-middle font-sans text-xs font-medium text-stone-700">будущее — только просмотр</span>
                @endif
            </p>
        </div>

        @if ($next = $selected->next())
            <a href="{{ route('dashboard', ['date' => $next->format('Y-m-d')]) }}" class="rounded-md border border-stone-300 bg-white px-3 py-1.5 hover:bg-stone-50" aria-label="Следующий день: {{ Ru::dayLong($next) }}">→</a>
        @endif
        @unless ($selected->isToday())
            <a href="{{ route('dashboard') }}" class="rounded-md bg-stone-900 px-2 py-1.5 text-sm font-medium text-white hover:bg-stone-700 sm:px-3">Сегодня</a>
        @endunless
        <button type="button" class="rounded-md border border-stone-300 bg-white px-3 py-1.5 lg:hidden" x-on:click="calendarOpen = ! calendarOpen" x-bind:aria-expanded="calendarOpen" aria-controls="calendar-panel">
            <span aria-hidden="true">📅</span><span class="sr-only">Календарь</span>
        </button>
    </div>
</div>
