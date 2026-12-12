{{-- Карта Таро дня (F4): появляется только после «Вытянуть карту» (L11), фиксируется за днём (D13, L12). --}}
@php use App\Support\Ru; @endphp
<section id="tarot" aria-labelledby="tarot-title" class="scroll-mt-20 rounded-lg border-t-4 border-violet-700 bg-white p-4 shadow-sm sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="tarot-title" class="font-serif text-xl font-bold">Карта дня</h2>
        @include('partials.fun-badge')
    </div>

    <div class="mt-3 flex flex-col gap-4 sm:flex-row">
        <div class="mx-auto w-36 shrink-0 [perspective:800px] sm:mx-0">
            @if ($tarot)
                <div class="relative aspect-[350/600] w-full overflow-hidden rounded-md bg-stone-100 shadow-md ring-1 ring-stone-300"
                     @if (session('drawn')) x-data x-init="matchMedia('(prefers-reduced-motion: reduce)').matches || $el.animate([{ transform: 'rotateY(90deg)', opacity: .2 }, { transform: 'rotateY(0)', opacity: 1 }], { duration: 650, easing: 'cubic-bezier(.2,.7,.3,1)' })" @endif>
                    {{-- Если изображение не загрузилось — остаются название и значение рядом, alt-текст и заглушка. --}}
                    <div class="absolute inset-0 flex items-center justify-center p-2 text-center font-serif text-sm text-stone-500" aria-hidden="true">{{ $tarot['name'] }}</div>
                    <img src="{{ asset($tarot['image']) }}" width="350" height="600"
                         alt="Карта «{{ $tarot['name'] }}»{{ $tarot['reversed'] ? ', перевёрнутая' : '' }} — колода Райдера–Уэйта, 1909"
                         onerror="this.style.display='none'"
                         @class(['relative h-full w-full object-cover', 'rotate-180' => $tarot['reversed']])>
                </div>
            @else
                <div class="flex aspect-[350/600] w-full items-center justify-center rounded-md bg-violet-900 text-4xl text-violet-200 shadow-md ring-4 ring-inset ring-violet-300/40 [background-image:repeating-linear-gradient(45deg,transparent_0_8px,rgb(255_255_255/.06)_8px_16px)]" aria-hidden="true">✦</div>
            @endif
        </div>

        <div class="min-w-0 flex-1">
            @if ($tarot)
                <p class="font-serif text-xl font-bold">{{ $tarot['name'] }}</p>
                <p class="text-sm {{ $tarot['reversed'] ? 'text-amber-800' : 'text-stone-500' }}">
                    {{ $tarot['reversed'] ? '↻ Перевёрнутое положение' : 'Прямое положение' }}
                </p>
                <ul class="mt-2 flex flex-wrap gap-1" aria-label="Ключевые слова">
                    @foreach ($tarot['keywords'] as $kw)
                        <li class="rounded-full bg-violet-50 px-2 py-0.5 text-xs text-violet-900">{{ $kw }}</li>
                    @endforeach
                </ul>
                <p class="mt-2 text-stone-700">{{ $tarot['meaning'] }}</p>
                <p class="mt-3 text-xs text-stone-500">Вытянута {{ Ru::dayMonth($tarot['drawn_at']) }} в {{ $tarot['drawn_at']->format('H:i') }}.</p>
            @else
                <p class="text-stone-600">
                    @if ($selected->isFuture())
                        Карту на будущий день вытянуть нельзя — она тянется в свой день.
                    @else
                        Сосредоточьтесь на дне и вытяните одну карту из 78 — она «расскажет», каким он может быть.
                    @endif
                </p>
                <form method="POST" action="{{ route('tarot.draw') }}" class="mt-3" x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
                    @csrf
                    <input type="hidden" name="date" value="{{ $selected->key() }}">
                    <button type="submit" @disabled($selected->isFuture()) x-bind:disabled="busy || {{ $selected->isFuture() ? 'true' : 'false' }}"
                            class="rounded-md bg-violet-700 px-4 py-2 font-medium text-white hover:bg-violet-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-stone-300 disabled:text-stone-600">
                        Вытянуть карту
                    </button>
                </form>
            @endif
            <p class="mt-3 text-xs text-stone-500">Правило: карта дня тянется один раз и закрепляется за этим днём вместе с положением. Будущие дни — только после их наступления.</p>
        </div>
    </div>
</section>
