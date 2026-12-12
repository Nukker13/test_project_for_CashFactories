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
        [x-cloak] { display: none !important; }
        /* Во время htmx-запроса подборка приглушается — видно, что идёт обновление (V4). */
        .news-feed.htmx-request > :not(.news-skeleton) { opacity: .45; transition: opacity .2s; }
    </style>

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
        <div class="mx-auto max-w-7xl px-4 py-3 flex items-baseline justify-between gap-4">
            <a href="{{ route('dashboard') }}" class="font-serif text-2xl font-bold tracking-tight">Мой день</a>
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
