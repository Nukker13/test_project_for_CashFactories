{{-- Подборка новостей: только реальные новости из RSS (L7). Ошибки источников — честно списком (L5). --}}
@php
    use App\Support\Topics;
    $failed = $sources->where('last_status', 'error');
    $updated = $sources->max('last_success_at');
@endphp

@if ($retry)
    {{-- Ленты грузит другой запрос: тихо перезапросить фрагмент через 3 с. --}}
    <div hx-get="{{ route('news.index') }}" hx-trigger="load delay:3s" hx-target="#news-feed" hx-swap="innerHTML"></div>
@endif

@if ($notice)
    <p class="mb-3 rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-900" role="status">{{ $notice }}</p>
@endif

@if ($state === 'empty')
    <div class="rounded-md border-l-4 border-red-600 bg-red-50 p-4 text-sm text-red-900" role="alert">
        <p class="font-medium">Не удалось загрузить ни одну ленту.</p>
        <p class="mt-1">Похоже, нет подключения к интернету или источники недоступны. Выдуманных новостей мы не показываем — попробуйте обновить позже.</p>
    </div>
@elseif ($state === 'pending')
    <p class="text-sm text-stone-600">{{ $retry ? 'Загружаем ленты…' : 'Ленты ещё не загружались — нажмите «Обновить».' }}</p>
@else
    @if ($state === 'stale')
        <p class="mb-3 rounded-md border-l-4 border-amber-500 bg-amber-50 px-3 py-2 text-sm text-amber-900" role="alert">
            Сейчас ни один источник не отвечает. Показаны сохранённые новости{{ $updated ? ', последнее успешное обновление — '.$updated->format('d.m H:i') : '' }}.
        </p>
    @endif

    <p class="mb-3 text-xs text-stone-500">
        Обновлено {{ $updated?->format('H:i') ?? '—' }} · источников: {{ $sources->count() }}, ответили: {{ $sources->count() - $failed->count() }}
    </p>

    @if ($failed->isNotEmpty() && $state !== 'stale')
        <ul class="mb-3 space-y-1 rounded-md border-l-4 border-amber-500 bg-amber-50 px-3 py-2 text-sm text-amber-900" role="status">
            @foreach ($failed as $source)
                <li>Источник «{{ $source->name }}» недоступен: {{ $source->last_error }}.</li>
            @endforeach
        </ul>
    @endif

    @if ($interests === [])
        <p class="mb-3 rounded-md bg-sky-50 px-3 py-2 text-sm text-sky-900">Интересы не заданы — подборка без персонализации по темам: свежие новости разных источников и ваши отметки. <a href="{{ route('profile.edit') }}" class="font-medium underline">Выбрать интересы</a></p>
    @endif
    @if ($ranked !== [] && $ranked[0]['score'] < 0)
        <p class="mb-3 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900">Почти всё вокруг вы отметили как неинтересное — новости не скрываются, а только опускаются. Можно <a href="{{ $oob ? '#adaptation' : route('dashboard').'#adaptation' }}" class="font-medium underline">сбросить адаптацию</a>.</p>
    @endif

    @if ($ranked === [])
        <p class="rounded-md border border-dashed border-stone-300 p-4 text-center text-sm text-stone-600">Новостей пока нет.</p>
    @else
        <ol class="grid gap-x-6 sm:grid-cols-2">
            @foreach ($ranked as $pos => $row)
                @php($item = $row['item'])
                @php($mark = $marks[$item->uid] ?? null)
                @php($shift = $shifts[$item->uid] ?? null)
                <li class="min-w-0 border-b border-stone-100 py-3">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-stone-500">
                        <span class="font-mono text-stone-400">{{ $pos + 1 }}</span>
                        @if ($shift === 'new')
                            <span class="rounded bg-sky-100 px-1 font-medium text-sky-800">новое в подборке</span>
                        @elseif (is_int($shift) && $shift !== 0)
                            <span @class(['rounded px-1 font-medium', 'bg-emerald-100 text-emerald-800' => $shift > 0, 'bg-red-100 text-red-800' => $shift < 0])
                                  title="Позиция изменилась после вашего действия">{{ $shift > 0 ? '↑'.$shift : '↓'.abs($shift) }}</span>
                        @endif
                        <span class="rounded bg-stone-100 px-1.5 py-0.5 font-medium text-stone-700">{{ Topics::name($item->topic) }}</span>
                        <span>{{ $item->source->name }}</span>
                        @if ($item->published_at)
                            <time datetime="{{ $item->published_at->toIso8601String() }}">{{ $item->published_at->format('d.m H:i') }}</time>
                        @endif
                    </div>
                    <a href="{{ $item->link }}" target="_blank" rel="noopener noreferrer nofollow"
                       class="mt-1 block font-serif text-lg font-bold leading-snug [overflow-wrap:anywhere] hover:underline">
                        {{ $item->title }}<span class="sr-only"> (откроется в новой вкладке)</span>
                    </a>
                    @if ($item->summary)
                        <p class="mt-1 line-clamp-2 text-sm text-stone-600 [overflow-wrap:anywhere]">{{ $item->summary }}</p>
                    @endif

                    <div class="mt-2 flex flex-wrap items-start gap-2">
                        <form method="POST" action="{{ route('news.feedback', $item->id) }}" hx-post="{{ route('news.feedback', $item->id) }}" hx-target="#news-feed" hx-indicator="#news-feed" hx-disabled-elt="find button" class="flex gap-1">
                            @csrf
                            <button type="submit" name="value" value="1" aria-pressed="{{ $mark === 1 ? 'true' : 'false' }}"
                                    title="{{ $mark === 1 ? 'Снять отметку' : 'Интересно — поднимать похожие' }}"
                                    @class(['rounded-md border px-2 py-1 text-xs disabled:opacity-50', 'border-emerald-700 bg-emerald-700 text-white' => $mark === 1, 'border-stone-300 hover:bg-emerald-50' => $mark !== 1])>👍 Интересно</button>
                            <button type="submit" name="value" value="-1" aria-pressed="{{ $mark === -1 ? 'true' : 'false' }}"
                                    title="{{ $mark === -1 ? 'Снять отметку' : 'Не интересно — опускать похожие' }}"
                                    @class(['rounded-md border px-2 py-1 text-xs disabled:opacity-50', 'border-red-700 bg-red-700 text-white' => $mark === -1, 'border-stone-300 hover:bg-red-50' => $mark !== -1])>👎 Не интересно</button>
                        </form>
                        <details class="min-w-0 flex-1 text-xs">
                            <summary class="cursor-pointer py-1 text-stone-500 hover:text-stone-800">Почему здесь · {{ sprintf('%+.1f', $row['score']) }}</summary>
                            <ul class="mt-1 space-y-0.5 rounded bg-stone-50 p-2 text-stone-700">
                                @forelse ($row['reasons'] as $r)
                                    <li class="flex justify-between gap-2"><span class="min-w-0">{{ $r['text'] }}</span><span class="shrink-0 font-mono">{{ sprintf('%+.1f', $r['value']) }}</span></li>
                                @empty
                                    <li>Нет персональных сигналов и даты публикации — новость в конце подборки.</li>
                                @endforelse
                                <li class="flex justify-between gap-2 border-t border-stone-200 pt-0.5 font-medium"><span>Итого</span><span class="font-mono">{{ sprintf('%+.1f', $row['score']) }}</span></li>
                            </ul>
                        </details>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
@endif

@if ($oob)
    {{-- Панель весов обновляется вместе с подборкой (htmx out-of-band). --}}
    @include('partials.adaptation-panel')
@endif
