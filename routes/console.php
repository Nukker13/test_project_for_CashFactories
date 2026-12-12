<?php

use App\Services\News\FeedFetcher;
use Illuminate\Support\Facades\Artisan;

Artisan::command('news:fetch', function (FeedFetcher $fetcher) {
    $this->info('Загружаю RSS-ленты…');
    $rows = [];
    foreach ($fetcher->fetchAll() as $slug => $r) {
        $rows[] = [$slug, $r['status'] === 'ok' ? 'OK' : 'ОШИБКА', $r['new'], $r['error'] ?? ''];
    }
    $this->table(['Источник', 'Статус', 'Новых', 'Ошибка'], $rows);
})->purpose('Загрузить реальные новости из всех RSS-источников и показать статус каждого');
