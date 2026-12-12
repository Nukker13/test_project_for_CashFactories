{{-- Виджет календаря (D3): всегда виден; на узком экране свёрнут в полосу с датой. --}}
@php
    use App\Support\Ru;
    $dayUrl = fn ($d) => route('dashboard', ['date' => $d->format('Y-m-d')]);
    $monthUrl = fn ($m) => route('dashboard', ['date' => $selected->key(), 'm' => $m->format('Y-m')]);
@endphp
<section aria-labelledby="calendar-title" class="rounded-lg bg-white p-4 shadow-sm">
    <div class="flex items-center justify-between gap-2">
        @if ($calendar->prevMonth)
            <a href="{{ $monthUrl($calendar->prevMonth) }}" class="rounded px-2 py-1 hover:bg-stone-100" aria-label="Предыдущий месяц">‹</a>
        @else
            <span class="px-2 py-1 text-stone-300" aria-hidden="true">‹</span>
        @endif
        <h2 id="calendar-title" class="font-serif text-lg font-bold capitalize">{{ Ru::month($calendar->month) }}</h2>
        @if ($calendar->nextMonth)
            <a href="{{ $monthUrl($calendar->nextMonth) }}" class="rounded px-2 py-1 hover:bg-stone-100" aria-label="Следующий месяц">›</a>
        @else
            <span class="px-2 py-1 text-stone-300" aria-hidden="true">›</span>
        @endif
    </div>

    <table class="mt-2 w-full table-fixed border-collapse text-center text-sm">
        <thead>
            <tr>
                @foreach (Ru::weekdaysShort() as $i => $wd)
                    <th scope="col" @class(['py-1 text-xs font-medium', 'text-stone-500' => $i < 5, 'text-red-700/70' => $i >= 5])>{{ $wd }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($calendar->weeks as $week)
                <tr>
                    @foreach ($week as $day)
                        <td class="p-0.5">
                            @if ($day['selectable'])
                                <a href="{{ $dayUrl($day['date']) }}"
                                   @if ($day['isSelected']) aria-current="date" @endif
                                   title="{{ Ru::dayLong($day['date']) }}{{ $day['hasChecks'] ? ' · есть отметки' : '' }}"
                                   @class([
                                       'relative mx-auto flex aspect-square w-full max-w-10 items-center justify-center rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-900',
                                       'bg-stone-900 font-bold text-white' => $day['isSelected'],
                                       'ring-2 ring-red-700' => $day['isToday'] && ! $day['isSelected'],
                                       'hover:bg-stone-100' => ! $day['isSelected'],
                                       'text-stone-300' => ! $day['inMonth'] && ! $day['isSelected'],
                                       'text-stone-400' => $day['inMonth'] && $day['isFuture'] && ! $day['isSelected'],
                                   ])>
                                    {{ $day['date']->day }}
                                    @if ($day['hasChecks'])
                                        <span @class(['absolute bottom-1 h-1.5 w-1.5 rounded-full', 'bg-white' => $day['isSelected'], 'bg-emerald-600' => ! $day['isSelected']]) aria-hidden="true"></span>
                                    @endif
                                </a>
                            @else
                                <span class="mx-auto flex aspect-square w-full max-w-10 items-center justify-center text-stone-200" aria-hidden="true">{{ $day['date']->day }}</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
        <span class="flex items-center gap-3">
            <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-full ring-2 ring-red-700"></span>сегодня</span>
            <span class="flex items-center gap-1"><span class="inline-block h-1.5 w-1.5 rounded-full bg-emerald-600"></span>есть отметки</span>
        </span>
        @unless ($selected->isToday() && $calendar->month->equalTo($selected->today->startOfMonth()))
            <a href="{{ route('dashboard') }}" class="rounded-md border border-stone-300 px-2 py-1 font-medium text-stone-700 hover:bg-stone-100">Сегодня</a>
        @endunless
    </div>
</section>
