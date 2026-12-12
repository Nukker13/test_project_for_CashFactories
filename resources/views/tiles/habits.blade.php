{{-- Плитка привычек: отметки относятся к выбранному дню (L8); будущее — только просмотр (D12). --}}
@php use App\Support\Ru; @endphp
<section id="habits" aria-labelledby="habits-title" class="scroll-mt-20 rounded-lg border-t-4 border-emerald-700 bg-white p-4 shadow-sm sm:p-5">
    <div class="flex items-baseline justify-between gap-2">
        <h2 id="habits-title" class="font-serif text-xl font-bold">Привычки</h2>
        <span class="text-xs text-stone-500">за {{ Ru::dayMonth($selected->date) }}</span>
    </div>

    @if ($selected->isFuture())
        <p class="mt-2 rounded bg-stone-100 px-3 py-2 text-sm text-stone-600">Это будущий день: отметить заранее нельзя — отметка фиксирует факт выполнения.</p>
    @endif

    @if (empty($habits))
        <div class="mt-4 rounded-md border border-dashed border-stone-300 p-4 text-center text-sm text-stone-600">
            <p class="font-medium">Привычек пока нет.</p>
            <p class="mt-1">Добавьте первую, например «Зарядка» или «10 страниц книги», и отмечайте её каждый день.</p>
        </div>
    @else
        <ul class="mt-3 max-h-[28rem] divide-y divide-stone-100 overflow-y-auto pr-1">
            @foreach ($habits as $row)
                @php($habit = $row['habit'])
                <li class="flex items-center gap-3 py-2" x-data="{ confirming: false }">
                    <form method="POST" action="{{ route('habits.toggle', $habit) }}" x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
                        @csrf
                        <input type="hidden" name="date" value="{{ $selected->key() }}">
                        <button type="submit"
                                @disabled($selected->isFuture())
                                x-bind:disabled="busy || {{ $selected->isFuture() ? 'true' : 'false' }}"
                                aria-pressed="{{ $row['checked'] ? 'true' : 'false' }}"
                                title="{{ $selected->isFuture() ? 'Нельзя отметить заранее' : ($row['checked'] ? 'Снять отметку' : 'Отметить выполнение') }}"
                                @class([
                                    'flex h-8 w-8 shrink-0 items-center justify-center rounded-md border-2 text-lg leading-none focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-1',
                                    'border-emerald-700 bg-emerald-700 text-white' => $row['checked'],
                                    'border-stone-300 bg-white text-transparent hover:border-emerald-700' => ! $row['checked'] && ! $selected->isFuture(),
                                    'cursor-not-allowed border-stone-200 bg-stone-100 text-transparent' => $selected->isFuture(),
                                ])>
                            ✓<span class="sr-only">{{ $row['checked'] ? 'Снять отметку' : 'Отметить' }}: {{ $habit->name }}</span>
                        </button>
                    </form>

                    <div class="min-w-0 flex-1">
                        <p @class(['break-words font-medium [overflow-wrap:anywhere]', 'text-stone-500 line-through decoration-emerald-700/50' => $row['checked']])>{{ $habit->name }}</p>
                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-stone-500">
                            <span class="flex gap-0.5" aria-label="История за {{ count($row['history']) }} дней">
                                @foreach ($row['history'] as $h)
                                    <span title="{{ Ru::dayLong($h['date']) }}: {{ $h['isFuture'] ? 'будущее' : ($h['checked'] ? 'выполнено' : 'нет отметки') }}"
                                          @class(['inline-block h-2.5 w-2.5 rounded-sm', 'bg-emerald-600' => $h['checked'], 'bg-stone-200' => ! $h['checked'] && ! $h['isFuture'], 'border border-dashed border-stone-300' => $h['isFuture']])></span>
                                @endforeach
                            </span>
                            <span>серия: {{ $row['streak'] }} {{ Ru::plural($row['streak'], 'день', 'дня', 'дней') }}</span>
                            <span>всего: {{ $row['total'] }}</span>
                        </div>
                    </div>

                    {{-- Удаление: с Alpine — инлайн-подтверждение (без confirm()); без Alpine/JS кнопка просто удаляет. --}}
                    {{-- Без Alpine (CDN недоступен) — аварийное подтверждение браузера, чтобы не удалить историю случайно. --}}
                    <form method="POST" action="{{ route('habits.destroy', $habit) }}" class="shrink-0" onsubmit="return !! window.Alpine || confirm('Удалить привычку вместе с историей отметок?')">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="date" value="{{ $selected->key() }}">
                        <button type="submit" x-show="! confirming" x-on:click.prevent="confirming = true" class="rounded px-2 py-1 text-stone-400 hover:bg-red-50 hover:text-red-700" title="Удалить привычку" aria-label="Удалить привычку {{ $habit->name }}">✕</button>
                        <span x-show="confirming" x-cloak class="flex items-center gap-1 text-xs">
                            <span class="text-stone-600">Удалить с историей?</span>
                            <button type="submit" class="rounded bg-red-700 px-2 py-1 font-medium text-white hover:bg-red-800">Да</button>
                            <button type="button" x-on:click="confirming = false" class="rounded border border-stone-300 px-2 py-1 hover:bg-stone-50">Нет</button>
                        </span>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('habits.store') }}" class="mt-4 flex gap-2" x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf
        <input type="hidden" name="date" value="{{ $selected->key() }}">
        <label for="habit-name" class="sr-only">Новая привычка</label>
        <input id="habit-name" name="name" type="text" maxlength="{{ \App\Services\Habits\HabitService::MAX_NAME_LENGTH }}" required
               value="{{ is_string(old('name')) ? old('name') : '' }}" placeholder="Новая привычка"
               @class(['min-w-0 flex-1 rounded-md border px-3 py-2', 'border-red-500' => $errors->has('name'), 'border-stone-300' => ! $errors->has('name')])
               @error('name') aria-invalid="true" aria-describedby="habit-name-error" @enderror>
        <button type="submit" x-bind:disabled="busy" class="shrink-0 rounded-md bg-emerald-700 px-4 py-2 font-medium text-white hover:bg-emerald-800 disabled:opacity-60">Добавить</button>
    </form>
    @error('name')
        <p id="habit-name-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
    @enderror
</section>
