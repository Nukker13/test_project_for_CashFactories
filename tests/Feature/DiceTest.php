<?php

namespace Tests\Feature;

use App\Models\DiceRoll;
use App\Services\Fun\DiceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

class DiceTest extends TestCase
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

    public function test_no_result_before_action(): void
    {
        $this->get('/')->assertSee('Бросьте кубик')->assertDontSee('Бросок дня:');
    }

    public function test_values_stay_within_1_and_20_and_hit_both_edges(): void
    {
        $dice = new DiceService(new Randomizer(new Mt19937(42)));
        $today = CarbonImmutable::today();
        $values = [];
        for ($i = 0; $i < 400; $i++) {
            $values[] = $dice->roll($today, $today)->value;
        }

        $this->assertGreaterThanOrEqual(1, min($values));
        $this->assertLessThanOrEqual(20, max($values));
        $this->assertSame(1, min($values));
        $this->assertSame(20, max($values));
    }

    public function test_reroll_is_logged_and_first_is_roll_of_the_day(): void
    {
        $this->post('/dice', ['date' => '2026-12-10'])
            ->assertRedirect('/?date=2026-12-10#dice')
            ->assertSessionHas('status', fn ($m) => str_starts_with($m, 'Кубик брошен: выпало'));
        $this->post('/dice', ['date' => '2026-12-10']);
        $this->post('/dice', ['date' => '2026-12-10']);

        $rolls = DiceRoll::query()->orderBy('id')->get();
        $this->assertCount(3, $rolls);

        $this->get('/?date=2026-12-10')
            ->assertSee('Бросок дня: <strong>'.$rolls[0]->value.'</strong>', false)
            ->assertSee('История бросков за день (3)')
            ->assertSee('Бросить ещё раз');

        // Другой день — своя (пустая) история.
        $this->get('/?date=2026-12-11')->assertSee('Бросьте кубик')->assertDontSee('История бросков');
    }

    public function test_future_and_invalid_dates_are_rejected(): void
    {
        $this->post('/dice', ['date' => '2026-12-13'])->assertSessionHas('error', fn ($m) => str_contains($m, 'будущий'));
        foreach (['', 'abc', '1900-01-01', null] as $date) {
            $this->post('/dice', ['date' => $date])->assertSessionHas('error');
        }
        $this->post('/dice', ['date' => ['x']])->assertSessionHas('error');

        $this->assertSame(0, DiceRoll::count());
        $this->get('/?date=2026-12-13')->assertSee('Бросить за будущий день нельзя');
    }

    public function test_rolls_survive_reload(): void
    {
        $this->post('/dice', ['date' => '2026-12-12']);
        $value = DiceRoll::first()->value;

        $this->get('/')->assertSee('Выпало '.$value);
    }
}
