<?php

namespace Tests\Feature;

use App\Models\TarotDraw;
use App\Services\Fun\TarotService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

class TarotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-12-12 12:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_deck_has_78_cards_with_both_meanings_and_images(): void
    {
        $deck = require app_path('Data/tarot.php');

        $this->assertCount(78, $deck);
        $this->assertCount(22, array_filter($deck, fn ($c) => $c['arcana'] === 'major'));
        foreach (['wands', 'cups', 'swords', 'pentacles'] as $suit) {
            $this->assertCount(14, array_filter($deck, fn ($c) => $c['suit'] === $suit), $suit);
        }
        foreach ($deck as $key => $card) {
            foreach (['upright', 'reversed'] as $side) {
                $this->assertNotEmpty($card[$side]['meaning'], "{$key} {$side}");
                $this->assertGreaterThanOrEqual(3, count($card[$side]['keywords']), "{$key} {$side}");
            }
            $this->assertFileExists(public_path("images/tarot/{$key}.jpg"));
        }
    }

    public function test_no_card_before_action(): void
    {
        $this->get('/')->assertSee('Вытянуть карту')->assertDontSee('Прямое положение')->assertDontSee('Перевёрнутое положение');
        $this->assertSame(0, TarotDraw::count());
    }

    public function test_draw_is_fixed_for_the_day_and_survives_reload(): void
    {
        $this->post('/tarot', ['date' => '2026-12-10'])
            ->assertRedirect('/?date=2026-12-10#tarot')
            ->assertSessionHas('status', fn ($m) => str_starts_with($m, 'Ваша карта на 10 декабря'));

        $draw = TarotDraw::first();
        $card = app(TarotService::class)->cardFor(CarbonImmutable::parse('2026-12-10'));

        // Повторный запрос (двойной клик) — та же карта, без второй строки.
        $this->post('/tarot', ['date' => '2026-12-10'])->assertSessionHas('status', fn ($m) => str_contains($m, 'уже вытянута'));
        $this->assertSame(1, TarotDraw::count());
        $this->assertSame($draw->card_key, TarotDraw::first()->card_key);
        $this->assertSame($draw->reversed, TarotDraw::first()->reversed);

        $this->get('/?date=2026-12-10')
            ->assertSee($card['name'])
            ->assertSee($card['meaning'])
            ->assertSee($card['reversed'] ? 'Перевёрнутое положение' : 'Прямое положение')
            ->assertDontSee('Вытянуть карту</button>', false);

        // Другой день — своя карта ещё не вытянута.
        $this->get('/?date=2026-12-11')->assertSee('Вытянуть карту');
    }

    public function test_reversed_card_is_rotated_and_uses_reversed_meaning(): void
    {
        $deck = require app_path('Data/tarot.php');
        TarotDraw::query()->create(['date' => '2026-12-12', 'card_key' => 'major-16', 'reversed' => true, 'drawn_at' => now()]);

        $this->get('/')
            ->assertSee($deck['major-16']['reversed']['meaning'])
            ->assertDontSee($deck['major-16']['upright']['meaning'])
            ->assertSee('rotate-180', false)
            ->assertSee('Карта «Башня», перевёрнутая', false);
    }

    public function test_both_positions_occur(): void
    {
        $service = new TarotService(new Randomizer(new Mt19937(7)));
        $today = CarbonImmutable::today();
        $positions = [];
        for ($i = 0; $i < 40; $i++) {
            $positions[] = $service->draw($today->subDays($i), $today)['draw']->reversed;
        }

        $this->assertContains(true, $positions);
        $this->assertContains(false, $positions);
        $this->assertSame(40, TarotDraw::count());
    }

    public function test_future_and_invalid_dates_are_rejected(): void
    {
        $this->post('/tarot', ['date' => '2026-12-13'])->assertSessionHas('error', fn ($m) => str_contains($m, 'будущий'));
        foreach (['', 'abc', '2999-01-01', null] as $date) {
            $this->post('/tarot', ['date' => $date])->assertSessionHas('error');
        }
        $this->post('/tarot', ['date' => ['x']])->assertSessionHas('error');

        $this->assertSame(0, TarotDraw::count());
        $this->get('/?date=2026-12-13')->assertSee('Карту на будущий день вытянуть нельзя');
    }

    public function test_unknown_card_key_in_db_does_not_break_page(): void
    {
        TarotDraw::query()->create(['date' => '2026-12-12', 'card_key' => 'major-99', 'reversed' => false, 'drawn_at' => now()]);

        $this->get('/')->assertOk()->assertSee('Вытянуть карту');

        $this->post('/tarot', ['date' => '2026-12-12'])->assertSessionHas('status', fn ($m) => str_starts_with($m, 'Ваша карта'));
        $this->assertNotSame('major-99', TarotDraw::first()->card_key);
    }
}
