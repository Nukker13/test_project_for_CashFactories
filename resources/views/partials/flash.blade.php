{{-- Флеш-сообщение после каждого действия (V7). Видно и без JS; с Alpine — закрывается крестиком. --}}
@foreach (['status' => 'border-emerald-600 bg-emerald-50 text-emerald-900', 'error' => 'border-red-600 bg-red-50 text-red-900', 'warning' => 'border-amber-500 bg-amber-50 text-amber-900'] as $key => $classes)
    @if (session($key))
        <div x-data="{ open: true }" x-show="open" role="{{ $key === 'error' ? 'alert' : 'status' }}"
             class="mb-4 flex items-start justify-between gap-3 rounded-md border-l-4 px-4 py-3 text-sm {{ $classes }}">
            <span>{{ session($key) }}</span>
            <button type="button" x-on:click="open = false" class="shrink-0 opacity-60 hover:opacity-100" aria-label="Закрыть">✕</button>
        </div>
    @endif
@endforeach
