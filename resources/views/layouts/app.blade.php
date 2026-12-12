<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Мой день')</title>

    {{-- Базовые стили без CDN: страница остаётся читаемой, если Tailwind не загрузился --}}
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; margin: 0; line-height: 1.5; color: #1c1917; background: #f5f5f4; }
        img { max-width: 100%; height: auto; }
        /* Фолбэк без Tailwind. Слой base ниже utilities Tailwind, поэтому sm:inline и т.п. его перекрывают. */
        @layer base {
            .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }
            .hidden { display: none; }
            main section { background: #fff; padding: .75rem; }
            /* Подпись кнопки у <details> без Tailwind-варианта group-open. */
            details:not([open]) .when-open, details[open] .when-closed { display: none; }
            /* Видимый фокус клавиатуры; утилиты Tailwind (focus-visible:ring) могут его уточнить. */
            a:focus-visible, button:focus-visible, summary:focus-visible, input:focus-visible { outline: 3px solid #0369a1; outline-offset: 2px; }
        }
        [x-cloak] { display: none !important; }
        /* Во время htmx-запроса подборка приглушается — видно, что идёт обновление (V4). */
        .news-feed.htmx-request > :not(.news-skeleton) { opacity: .45; transition: opacity .2s; }
    </style>

    {{--
        Защита от двойной отправки обычных форм (двойной клик). Синхронно и без CDN: Alpine блокирует кнопку
        только на следующем тике, и второй клик успевал отправить форму ещё раз — браузер обрывал первый
        запрос, и встроенный сервер `php artisan serve` отвечал 404. htmx-формы защищены hx-disabled-elt.
    --}}
    <script>
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (e.defaultPrevented || form.hasAttribute('hx-post')) return;
            if (form.dataset.submitting) { e.preventDefault(); return; }
            form.dataset.submitting = '1';
        });
        // Возврат «Назад» из bfcache — формы снова доступны.
        window.addEventListener('pageshow', function () {
            document.querySelectorAll('form[data-submitting]').forEach(function (f) { delete f.dataset.submitting; });
        });
    </script>

    {{-- Без Node: Tailwind, Alpine и htmx через CDN (версии зафиксированы) --}}
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.1.13/dist/index.global.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.15.0/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/htmx.org@2.0.7/dist/htmx.min.js"></script>
    <style type="text/tailwindcss">
        @theme {
            --font-serif: Georgia, "Times New Roman", serif;
        }
    </style>
</head>
<body class="bg-stone-100 text-stone-900 antialiased" hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>
    <header class="border-b-4 border-stone-900 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="whitespace-nowrap font-serif text-2xl font-bold tracking-tight">Мой день</a>
            @yield('header-extra')
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6">
        @include('partials.flash')
        @yield('content')
    </main>

    <footer class="mx-auto max-w-7xl px-4 pb-8 text-xs text-stone-500">
        Гороскоп, установка дня, Таро и кубик — развлекательный контент. Новости — реальные RSS-ленты, ссылки ведут на источник.
    </footer>
</body>
</html>
