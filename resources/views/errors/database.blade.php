{{-- Самостоятельная страница: без layout, сессии и БД — их как раз нет. --}}
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>База данных не готова — Мой день</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; margin: 0; padding: 2rem 1rem; background: #f5f5f4; color: #1c1917; line-height: 1.5; }
        main { max-width: 40rem; margin: 0 auto; background: #fff; border-top: 4px solid #b91c1c; border-radius: .5rem; padding: 1.5rem; }
        h1 { font-family: Georgia, serif; margin-top: 0; }
        pre { background: #1c1917; color: #fafaf9; padding: .75rem 1rem; border-radius: .375rem; overflow-x: auto; }
    </style>
</head>
<body>
<main>
    <h1>База данных не готова</h1>
    <p>Файл SQLite не найден или таблицы ещё не созданы. Всё состояние приложения (профиль, привычки, отметки, кэш новостей) хранится в <code>database/database.sqlite</code>.</p>
    <p>Создайте базу командой в папке проекта и обновите страницу:</p>
    <pre>touch database/database.sqlite
php artisan migrate --seed</pre>
    <p>Или одной командой при первом запуске: <code>composer setup</code>.</p>
</main>
</body>
</html>
