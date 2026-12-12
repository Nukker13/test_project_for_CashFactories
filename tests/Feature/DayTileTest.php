<?php

namespace Tests\Feature;

use App\Services\Fun\DailyText;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DayTileTest extends TestCase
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

    public function test_without_profile_horoscope_asks_for_birth_date(): void
    {
        $this->get('/')
            ->assertSee('Установка дня')
            ->assertSee('Укажите дату рождения')
            ->assertSee('Развлечение');
    }

    public function test_horoscope_for_sign_and_selected_day(): void
    {
        $this->post('/profile', ['birth_date' => '1990-08-01']); // Лев
        $texts = new DailyText;

        $this->get('/?date=2026-12-05')
            ->assertSee('♌ Лев')
            ->assertSee($texts->horoscope(CarbonImmutable::parse('2026-12-05'), 'leo'))
            ->assertSee($texts->affirmation(CarbonImmutable::parse('2026-12-05')));

        $this->get('/?date=2026-12-06')->assertDontSee($texts->horoscope(CarbonImmutable::parse('2026-12-05'), 'leo'));
    }

    public function test_every_fun_tile_is_labelled(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertSame(3, substr_count($html, '✦ Развлечение')); // установка+гороскоп, Таро, кубик
    }
}
