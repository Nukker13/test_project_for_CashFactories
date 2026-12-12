{{-- Панель «Адаптация» (L2, L3, G3): что выучено из отметок, начальные параметры, сброс. --}}
@php
    use App\Support\Topics;
    $s = $adaptation['settings'];
    $fmt = fn ($v) => sprintf('%+.1f', $v);
@endphp
<section id="adaptation" aria-labelledby="adaptation-title" class="scroll-mt-20 rounded-lg border-t-4 border-sky-700 bg-white p-4 text-sm shadow-sm" @if ($oob ?? false) hx-swap-oob="true" @endif>
    <h2 id="adaptation-title" class="font-serif text-lg font-bold">Адаптация подборки</h2>
    <p class="mt-1 text-xs text-stone-500">Как ваши отметки «интересно / не интересно» меняют порядок новостей.</p>

    @if ($adaptation['total'] === 0)
        <p class="mt-3 rounded-md border border-dashed border-stone-300 p-3 text-stone-600">Отметок пока нет — порядок определяют интересы профиля и свежесть. Отметьте новость 👍 или 👎, и здесь появятся веса.</p>
    @else
        <h3 class="mt-3 text-xs font-medium uppercase tracking-wide text-stone-500">Веса тем <span class="normal-case">(от −{{ $s['topic_limit'] }} до +{{ $s['topic_limit'] }})</span></h3>
        <table class="mt-1 w-full text-left">
            <tbody>
                @foreach ($adaptation['topics'] as $w)
                    <tr class="border-b border-stone-100">
                        <td class="py-1">{{ Topics::name($w->key) }}</td>
                        <td class="py-1 text-right text-xs text-stone-500" title="интересно / не интересно">👍{{ $w->likes }} 👎{{ $w->dislikes }}</td>
                        <td @class(['py-1 pl-2 text-right font-mono font-medium', 'text-emerald-700' => $w->weight > 0, 'text-red-700' => $w->weight < 0, 'text-stone-400' => $w->weight == 0])>{{ $fmt($w->weight) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($adaptation['keywords'])
            <h3 class="mt-3 text-xs font-medium uppercase tracking-wide text-stone-500">Слова <span class="normal-case">(основы слов, до ±{{ $s['keyword_limit'] }}; показано {{ count($adaptation['keywords']) }} из {{ $adaptation['keywordsTotal'] }})</span></h3>
            <ul class="mt-1 flex flex-wrap gap-1">
                @foreach ($adaptation['keywords'] as $w)
                    <li @class(['rounded px-1.5 py-0.5 font-mono text-xs', 'bg-emerald-50 text-emerald-800' => $w->weight > 0, 'bg-red-50 text-red-800' => $w->weight < 0, 'bg-stone-100 text-stone-500' => $w->weight == 0])>{{ $w->key }}… {{ $fmt($w->weight) }}</li>
                @endforeach
            </ul>
        @endif

        <h3 class="mt-3 text-xs font-medium uppercase tracking-wide text-stone-500">Последние отметки ({{ $adaptation['total'] }})</h3>
        <ul class="mt-1 space-y-1">
            @foreach ($adaptation['recent'] as $f)
                <li class="flex items-center gap-1.5">
                    <span aria-hidden="true">{{ $f->value > 0 ? '👍' : '👎' }}</span><span class="sr-only">{{ $f->value > 0 ? 'интересно' : 'не интересно' }}:</span>
                    <span class="min-w-0 flex-1 truncate" title="{{ $f->title }}">{{ $f->title }}</span>
                    {{-- Снять отметку можно и здесь: новость могла уйти из подборки после «не интересно». --}}
                    @if ($f->news_item_id)
                        <form method="POST" action="{{ route('news.feedback', $f->news_item_id) }}" hx-post="{{ route('news.feedback', $f->news_item_id) }}" hx-target="#news-feed" hx-disabled-elt="find button" class="shrink-0">
                            @csrf
                            <button type="submit" name="value" value="{{ $f->value }}" class="rounded px-1 text-stone-400 hover:bg-stone-100 hover:text-stone-800" title="Снять отметку" aria-label="Снять отметку: {{ $f->title }}">✕</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <details class="mt-3">
        <summary class="cursor-pointer text-xs font-medium text-stone-600">Начальные параметры модели</summary>
        <ul class="mt-1 space-y-0.5 text-xs text-stone-600">
            <li>Тема в интересах профиля: <b>+{{ $s['interest_weight'] }}</b></li>
            <li>Отметка темы: <b>±{{ $s['topic_step'] }}</b>, предел ±{{ $s['topic_limit'] }}</li>
            <li>Отметка слова: <b>±{{ $s['keyword_step'] }}</b>, предел ±{{ $s['keyword_limit'] }}, сумма слов ±{{ $s['keywords_total_limit'] }}</li>
            <li>Свежесть: до <b>+{{ $s['freshness_weight'] }}</b>, убывает за {{ (int) $s['freshness_hours'] }} ч</li>
            <li>Не больше {{ (int) $s['max_per_source'] }} новостей одного источника в подборке из {{ (int) $s['top_size'] }}</li>
        </ul>
    </details>

    <form method="POST" action="{{ route('adaptation.reset') }}" class="mt-3" x-data="{ confirming: false }">
        @csrf
        <button type="button" x-show="! confirming" style="display: none" x-on:click="confirming = true" class="rounded-md border border-sky-700 px-3 py-1.5 text-xs font-medium text-sky-800 hover:bg-sky-50">Сбросить адаптацию</button>
        <noscript><button type="submit" class="rounded-md border border-sky-700 px-3 py-1.5 text-xs font-medium text-sky-800">Сбросить адаптацию</button></noscript>
        <span x-show="confirming" x-cloak class="flex flex-wrap items-center gap-1 text-xs">
            <span>Удалить отметки и веса? Профиль и привычки останутся.</span>
            <button type="submit" class="rounded bg-sky-700 px-2 py-1 font-medium text-white hover:bg-sky-800">Сбросить</button>
            <button type="button" x-on:click="confirming = false" class="rounded border border-stone-300 px-2 py-1 hover:bg-stone-50">Отмена</button>
        </span>
    </form>
</section>
