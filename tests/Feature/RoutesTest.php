<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoutesTest extends TestCase
{
    /**
     * Регрессия: POST /tarot уходил в 404, потому что public/tarot/ была папкой с картинками —
     * встроенный сервер (и nginx/Apache с try_files) отдаёт её как статику, не пуская запрос в Laravel.
     */
    public function test_no_route_collides_with_public_directory_or_file(): void
    {
        foreach (Route::getRoutes() as $route) {
            $first = explode('/', trim($route->uri(), '/'))[0];
            if ($first === '' || str_starts_with($first, '{')) {
                continue;
            }

            $this->assertFalse(file_exists(public_path($first)), "Маршрут /{$route->uri()} перекрыт public/{$first}");
        }
    }
}
