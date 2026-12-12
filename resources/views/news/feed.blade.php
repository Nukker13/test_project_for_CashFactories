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

    @if ($items->isEmpty())
        <p class="rounded-md border border-dashed border-stone-300 p-4 text-center text-sm text-stone-600">Новостей пока нет.</p>
    @else
        <ol class="grid gap-x-6 sm:grid-cols-2">
            @foreach ($items as $item)
                <li class="min-w-0 border-b border-stone-100 py-3">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-stone-500">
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
                </li>
            @endforeach
        </ol>
    @endif
@endif
