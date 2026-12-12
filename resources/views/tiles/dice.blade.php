{{-- Кубик D20 (F5): результат только после броска (L11); перебрасывать можно, всё логируется (D14, L12). --}}
@php $last = $rolls->last(); $first = $rolls->first(); @endphp
<section id="dice" aria-labelledby="dice-title" class="scroll-mt-20 rounded-lg border-t-4 border-violet-700 bg-white p-4 shadow-sm sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="dice-title" class="font-serif text-xl font-bold">Кубик D20</h2>
        @include('partials.fun-badge')
    </div>

    <div class="mt-3 flex items-center gap-4">
        <div @class([
                'flex h-20 w-20 shrink-0 items-center justify-center font-serif text-3xl font-bold [clip-path:polygon(50%_0,100%_25%,100%_75%,50%_100%,0_75%,0_25%)]',
                'bg-violet-700 text-white' => $last,
                'bg-stone-200 text-stone-400' => ! $last,
             ])
             @if ($last && session('rolled')) x-data x-init="matchMedia('(prefers-reduced-motion: reduce)').matches || $el.animate([{ transform: 'rotate(-200deg) scale(.6)' }, { transform: 'none' }], { duration: 500, easing: 'ease-out' })" @endif
             >
            <span aria-hidden="true">{{ $last?->value ?? '?' }}</span>
            <span class="sr-only">{{ $last ? 'Выпало '.$last->value : 'Бросков ещё не было' }}</span>
        </div>
        <div class="min-w-0 text-sm">
            @if ($last)
                <p>Бросок дня: <strong>{{ $first->value }}</strong> <span class="text-stone-500">(первый за день)</span></p>
                @if ($rolls->count() > 1)
                    <p class="text-stone-600">Последний: <strong>{{ $last->value }}</strong></p>
                @endif
            @else
                <p class="text-stone-600">{{ $selected->isFuture() ? 'Этот день ещё не наступил.' : 'Бросьте кубик — результат появится здесь.' }}</p>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('dice.roll') }}" class="mt-4" x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf
        <input type="hidden" name="date" value="{{ $selected->key() }}">
        <button type="submit" @disabled($selected->isFuture()) x-bind:disabled="busy || {{ $selected->isFuture() ? 'true' : 'false' }}"
                class="rounded-md bg-violet-700 px-4 py-2 font-medium text-white hover:bg-violet-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-stone-300 disabled:text-stone-600">
            {{ $last ? 'Бросить ещё раз' : 'Бросить кубик' }}
        </button>
        @if ($selected->isFuture())
            <p class="mt-1 text-xs text-stone-500">Бросить за будущий день нельзя.</p>
        @endif
    </form>

    <p class="mt-3 text-xs text-stone-500">Правило: перебрасывать можно сколько угодно — каждый бросок записывается в историю дня, а «броском дня» считается первый.</p>

    @if ($rolls->count() > 1)
        <details class="mt-2 text-sm">
            <summary class="cursor-pointer text-stone-600">История бросков за день ({{ $rolls->count() }})</summary>
            <ol class="mt-1 max-h-40 list-decimal overflow-y-auto pl-6 text-stone-700">
                @foreach ($rolls as $roll)
                    <li><strong>{{ $roll->value }}</strong> <span class="text-stone-500">— брошен {{ $roll->rolled_at->format('Y-m-d') === $selected->key() ? '' : $roll->rolled_at->format('d.m').' ' }}в {{ $roll->rolled_at->format('H:i:s') }}</span></li>
                @endforeach
            </ol>
        </details>
    @endif
</section>
