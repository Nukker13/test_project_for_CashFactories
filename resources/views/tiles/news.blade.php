{{-- Плитка новостей: грузится htmx-запросом (скелетоны на время загрузки, V4); без JS — ссылка на страницу. --}}
<section id="news" aria-labelledby="news-title" class="scroll-mt-20 rounded-lg border-t-4 border-stone-900 bg-white p-4 shadow-sm sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="news-title" class="font-serif text-2xl font-bold">Новости для вас</h2>
        {{-- Форма работает и без JS (POST → страница новостей); с htmx — обновляет только подборку. --}}
        <form method="POST" action="{{ route('news.refresh') }}" hx-post="{{ route('news.refresh') }}" hx-target="#news-feed" hx-indicator="#news-feed" hx-disabled-elt="find button"
              hx-on::after-request="if (! event.detail.successful) document.getElementById('news-feed').innerHTML = document.getElementById('news-error').innerHTML">
            @csrf
            <button type="submit" class="rounded-md border border-stone-300 px-3 py-1.5 text-sm hover:bg-stone-50 disabled:cursor-wait disabled:opacity-50">↻ Обновить</button>
        </form>
    </div>

    <div id="news-feed" class="news-feed mt-3" aria-live="polite" aria-busy="false"
         hx-get="{{ route('news.index') }}" hx-trigger="load" hx-indicator="#news-feed"
         hx-on::before-request="this.setAttribute('aria-busy', 'true')"
         hx-on::after-request="this.setAttribute('aria-busy', 'false'); if (! event.detail.successful) this.innerHTML = document.getElementById('news-error').innerHTML">
        <div class="news-skeleton grid gap-x-6 sm:grid-cols-2" aria-hidden="true">
            @for ($i = 0; $i < 6; $i++)
                <div class="animate-pulse border-b border-stone-100 py-3">
                    <div class="h-3 w-32 rounded bg-stone-200"></div>
                    <div class="mt-2 h-5 w-full rounded bg-stone-200"></div>
                    <div class="mt-1 h-5 w-2/3 rounded bg-stone-200"></div>
                </div>
            @endfor
        </div>
        <p class="sr-only">Загружаем новости…</p>
        <noscript><p class="text-sm"><a href="{{ route('news.index') }}" class="underline">Открыть подборку новостей</a> (JavaScript отключён).</p></noscript>
    </div>

    {{-- htmx не загрузился с CDN (JS при этом работает) — вместо вечных скелетонов ссылка на страницу новостей. --}}
    <script>
        setTimeout(function () {
            if (! window.htmx) {
                document.getElementById('news-feed').innerHTML = '<p class="text-sm">Не удалось загрузить скрипты интерфейса. <a class="underline" href="{{ route('news.index') }}">Открыть подборку новостей</a></p>';
            }
        }, 4000);
    </script>

    <template id="news-error">
        <div class="rounded-md border-l-4 border-red-600 bg-red-50 p-4 text-sm text-red-900" role="alert">
            Не удалось получить подборку от сервера. Проверьте, что приложение запущено, и нажмите «Обновить».
        </div>
    </template>
</section>
