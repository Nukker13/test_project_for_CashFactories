<?php

namespace App\Http\Controllers;

use App\Models\NewsItem;
use App\Models\Profile;
use App\Services\News\AdaptationService;
use App\Services\News\NewsFeed;
use App\Services\News\NewsRanker;
use App\Support\Topics;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NewsController extends Controller
{
    /** Сессионный флаг: после действия пользователя показать сдвиги позиций ↑↓. */
    public const SHIFT_FLAG = 'news_shift_pending';

    public function __construct(
        private readonly NewsFeed $feed,
        private readonly NewsRanker $ranker,
        private readonly AdaptationService $adaptation,
    ) {}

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

    /** «Интересно» / «Не интересно». Повторный клик по той же кнопке снимает отметку. */
    public function feedback(Request $request, int $item): Response|RedirectResponse
    {
        $news = NewsItem::query()->find($item);
        // Строго «1» или «-1»: (int) от подменённого массива value[] дал бы 1.
        $raw = $request->input('value');
        $value = is_scalar($raw) && in_array((string) $raw, ['1', '-1'], true) ? (int) $raw : 0;

        if ($news === null || $value === 0) {
            $message = $news === null ? 'Эта новость уже удалена из кэша — подборка обновлена.' : 'Некорректная отметка.';

            return $request->header('HX-Request')
                ? $this->render($request, $message)
                : redirect()->to(route('news.index'))->with('error', $message);
        }

        $result = $this->adaptation->mark($news, $value);
        $request->session()->put(self::SHIFT_FLAG, true);

        $topic = Topics::name($news->topic);
        $message = match ($result) {
            1 => "Отмечено «интересно»: новости о теме «{$topic}» и с похожими словами поднимутся.",
            -1 => "Отмечено «не интересно»: новости о теме «{$topic}» и с похожими словами опустятся.",
            default => 'Отметка снята — её вклад в веса убран.',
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
        $interests = Profile::current()?->interests ?? [];

        $ranked = $this->ranker->rank($items, $interests, $this->adaptation->weights(), $this->adaptation->settings(), CarbonImmutable::now());

        $data = [
            'ranked' => $ranked,
            'shifts' => $this->shifts($request, $ranked),
            'marks' => $this->adaptation->marks(),
            'interests' => $interests,
            'sources' => $sources,
            'state' => $this->feed->state($sources, $items->count()),
            'notice' => $notice,
            'retry' => $retry,
            'adaptation' => $this->adaptation->panel(),
            'oob' => (bool) $request->header('HX-Request'),
        ];

        // Один URL отдаёт фрагмент (htmx) или страницу (без JS) — Vary, чтобы кэш браузера их не путал.
        return response()->view($request->header('HX-Request') ? 'news.feed' : 'news.page', $data)->header('Vary', 'HX-Request');
    }

    /**
     * Сдвиг позиций относительно предыдущего показа (C2, C3): показывается только после действия
     * пользователя (отметка, смена интересов, сброс), чтобы обычная перезагрузка не рисовала стрелки.
     *
     * @return array<string, int|string> uid → сдвиг (+ вверх, − вниз) или 'new'
     */
    private function shifts(Request $request, array $ranked): array
    {
        $order = array_map(fn ($row) => $row['item']->uid, $ranked);
        $previous = $request->session()->get('news_order', []);
        $show = $request->session()->pull(self::SHIFT_FLAG, false);
        $request->session()->put('news_order', $order);

        if (! $show || $previous === []) {
            return [];
        }

        $previousPos = array_flip($previous);
        $shifts = [];
        foreach ($order as $i => $uid) {
            $shifts[$uid] = isset($previousPos[$uid]) ? $previousPos[$uid] - $i : 'new';
        }

        return $shifts;
    }
}
