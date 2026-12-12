<?php

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelectedDayTest extends TestCase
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

    public function test_default_is_today(): void
    {
        $this->get('/')->assertOk()->assertSee('сб, 12 декабря 2026')->assertSee('декабрь 2026');
    }

    public function test_selected_day_and_neighbour_links(): void
    {
        $this->get('/?date=2026-01-01')
            ->assertOk()
            ->assertSee('чт, 1 января 2026')
            ->assertSee('январь 2026')
            ->assertSee('date=2025-12-31', false)
            ->assertSee('date=2026-01-02', false)
            ->assertSee('aria-current="date"', false);
    }

    public function test_bad_dates_fall_back_with_warning_and_no_500(): void
    {
        foreach (['2026-13-45', 'abc', '', '1900-01-01', '2999-12-31'] as $raw) {
            $this->get('/?date='.urlencode($raw))
                ->assertOk()
                ->assertSee('сб, 12 декабря 2026')
                ->assertSee('показан сегодняшний день');
        }

        $this->get('/?date[]=x')->assertOk()->assertSee('показан сегодняшний день');
        $this->get('/?m[]=x&date=2026-12-01')->assertOk()->assertSee('декабрь 2026');
    }

    public function test_future_day_is_marked_view_only(): void
    {
        $this->get('/?date=2026-12-13')->assertOk()->assertSee('будущее<span class="hidden sm:inline"> — только просмотр', false);
    }

    public function test_month_navigation_keeps_selected_day(): void
    {
        $this->get('/?date=2026-12-05&m=2027-01')
            ->assertOk()
            ->assertSee('январь 2027')
            ->assertSee('сб, 5 декабря');
    }

    public function test_today_follows_moscow_timezone_near_midnight(): void
    {
        // 21:30 UTC 12 декабря = 00:30 МСК 13 декабря.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-12 21:30:00', 'UTC'));

        $this->get('/')->assertSee('вс, 13 декабря 2026');
    }

    public function test_calendar_stays_open_when_paging_months(): void
    {
        $this->get('/?date=2026-12-12&m=2026-11')->assertSee('calendarOpen: true', false);
        $this->get('/?date=2026-12-12')->assertSee('calendarOpen: false', false);
    }
}
