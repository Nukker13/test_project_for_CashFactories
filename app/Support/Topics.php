<?php

namespace App\Support;

use App\Services\News\TopicClassifier;

final class Topics
{
    /** @return array<string, string> slug => название (выбираемые интересы) */
    public static function all(): array
    {
        return require app_path('Data/topics.php');
    }

    public static function name(string $slug): string
    {
        return $slug === TopicClassifier::GENERAL ? 'Общее' : (self::all()[$slug] ?? $slug);
    }
}
