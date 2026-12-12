<?php

namespace App\Http\Controllers;

use App\Services\News\NewsFeed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NewsController extends Controller
{
    public function __construct(private readonly NewsFeed $feed) {}

    /** htmx-фрагмент подборки; без htmx — отдельная страница (работает без JS). */
    public function index(Request $request): Response
    {
        $result = $this->feed->refreshIfStale();

        return $this->render($request, $result === 'busy' ? 'Ленты обновляются в соседнем запросе — подборка обновится через несколько секунд.' : null, $result === 'busy');
    }

    public function refresh(Request $request): Response|RedirectResponse
    {
        $message = match ($this->feed->refresh()) {
            'done' => 'Ленты обновлены.',
            'busy' => 'Обновление уже идёт — подборка обновится через несколько секунд.',
            default => 'Ленты обновлялись только что — подождите полминуты.',
        };

        if (! $request->header('HX-Request')) {
            return redirect()->to(route('news.index'))->with('status', $message);
        }

        return $this->render($request, $message);
    }

    private function render(Request $request, ?string $notice = null, bool $retry = false): Response
    {
        $items = $this->feed->items();
        $sources = $this->feed->sources();

        $data = [
            'items' => $items->take(30),
            'sources' => $sources,
            'state' => $this->feed->state($sources, $items->count()),
            'notice' => $notice,
            'retry' => $retry,
        ];

        // Один URL отдаёт фрагмент (htmx) или страницу (без JS) — Vary, чтобы кэш браузера их не путал.
        return response()->view($request->header('HX-Request') ? 'news.feed' : 'news.page', $data)->header('Vary', 'HX-Request');
    }
}
