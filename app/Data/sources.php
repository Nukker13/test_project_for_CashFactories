<?php

// RSS-источники (intent.md §5): только русскоязычные ленты без ключей.
// topic = null — общая лента: тема новости берётся из <category> (app/Data/category_map.php) или ключевых слов.

return [
    'lenta' => ['name' => 'Lenta.ru', 'url' => 'https://lenta.ru/rss/news', 'topic' => null],
    'tass' => ['name' => 'ТАСС', 'url' => 'https://tass.ru/rss/v2.xml', 'topic' => null],
    'rbc' => ['name' => 'РБК', 'url' => 'https://rssexport.rbc.ru/rbcnews/news/30/full.rss', 'topic' => 'economy'],
    'habr' => ['name' => 'Хабр', 'url' => 'https://habr.com/ru/rss/articles/?fl=ru', 'topic' => 'tech'],
    '3dnews' => ['name' => '3DNews', 'url' => 'https://3dnews.ru/news/rss/', 'topic' => 'tech'],
    'nplus1' => ['name' => 'N+1', 'url' => 'https://nplus1.ru/rss', 'topic' => 'science'],
    'nakedscience' => ['name' => 'Naked Science', 'url' => 'https://naked-science.ru/feed', 'topic' => 'science'],
    'championat' => ['name' => 'Чемпионат', 'url' => 'https://www.championat.com/rss/news/', 'topic' => 'sport'],
    'stopgame' => ['name' => 'StopGame', 'url' => 'https://stopgame.ru/rss/rss_news.xml', 'topic' => 'games'],
    'filmru' => ['name' => 'Film.ru', 'url' => 'https://www.film.ru/rss.xml', 'topic' => 'culture'],
];
