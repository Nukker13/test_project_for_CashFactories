<?php

namespace App\Services\Fun;

use App\Models\TarotDraw;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Random\Randomizer;

/**
 * Карта Таро дня (D6, D13): одна карта из 78 на выбранный день, только по действию пользователя.
 * После вытягивания карта и положение (50/50 прямое/перевёрнутое) фиксируются и больше не меняются.
 */
class TarotService
{
    /** @var array<string, array{name: string, arcana: string, suit: ?string, upright: array{keywords: list<string>, meaning: string}, reversed: array{keywords: list<string>, meaning: string}}> */
    private array $deck;

    public function __construct(private readonly Randomizer $random = new Randomizer)
    {
        $this->deck = require app_path('Data/tarot.php');
    }

    /**
     * Вытянуть карту на день. Повторный вызов (двойной клик) вернёт уже зафиксированную карту.
     *
     * @return array{draw: TarotDraw, created: bool}
     *
     * @throws DomainException для будущих дней
     */
    public function draw(CarbonImmutable $date, CarbonImmutable $today): array
    {
        if ($date->greaterThan($today)) {
            throw new DomainException('Карту на будущий день вытянуть нельзя — она тянется в свой день или позже.');
        }

        $key = $date->format('Y-m-d');
        $keys = array_keys($this->deck);

        // Карта, которой больше нет в колоде (данные поменялись), не должна навсегда «запереть» день.
        TarotDraw::query()->where('date', $key)->whereNotIn('card_key', $keys)->delete();

        // insertOrIgnore + UNIQUE(date): при гонке двух запросов останется первая карта.
        $inserted = DB::table('tarot_draws')->insertOrIgnore([
            'date' => $key,
            'card_key' => $keys[$this->random->getInt(0, count($keys) - 1)],
            'reversed' => $this->random->getInt(0, 1) === 1,
            'drawn_at' => CarbonImmutable::now(),
        ]);

        return [
            'draw' => TarotDraw::query()->where('date', $key)->firstOrFail(),
            'created' => $inserted > 0,
        ];
    }

    /**
     * Карта дня для показа или null, если ещё не вытянута.
     *
     * @return array{key: string, name: string, reversed: bool, keywords: list<string>, meaning: string, image: string, drawn_at: CarbonImmutable}|null
     */
    public function cardFor(CarbonImmutable $date): ?array
    {
        $draw = TarotDraw::query()->where('date', $date->format('Y-m-d'))->first();
        if ($draw === null || ! isset($this->deck[$draw->card_key])) {
            return null;
        }

        $card = $this->deck[$draw->card_key];
        $side = $draw->reversed ? $card['reversed'] : $card['upright'];

        return [
            'key' => $draw->card_key,
            'name' => $card['name'],
            'reversed' => $draw->reversed,
            'keywords' => $side['keywords'],
            'meaning' => $side['meaning'],
            'image' => 'images/tarot/'.$draw->card_key.'.jpg',
            'drawn_at' => $draw->drawn_at,
        ];
    }

    public function deckSize(): int
    {
        return count($this->deck);
    }
}
