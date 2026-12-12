<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\HabitCheck;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitTest extends TestCase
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

    private function habit(string $name = 'Зарядка'): Habit
    {
        $this->post('/habits', ['name' => $name, 'date' => '2026-12-12'])->assertSessionHasNoErrors();

        return Habit::query()->latest('id')->first();
    }

    public function test_empty_state(): void
    {
        $this->get('/')->assertSee('Привычек пока нет');
    }

    public function test_create_and_survive_reload(): void
    {
        $this->post('/habits', ['name' => '  Зарядка  ', 'date' => '2026-12-10'])
            ->assertRedirect('/?date=2026-12-10#habits')
            ->assertSessionHas('status', 'Привычка «Зарядка» добавлена.');

        $this->get('/')->assertSee('Зарядка')->assertDontSee('Привычек пока нет');
        $this->get('/?date=2026-12-01')->assertSee('Зарядка'); // привычка постоянная (D11)
    }

    public function test_rejects_empty_whitespace_and_too_long_names(): void
    {
        foreach (['', '   ', "\t\n"] as $name) {
            $this->post('/habits', ['name' => $name])->assertSessionHasErrors(['name' => 'Введите название привычки.']);
        }
        $this->post('/habits', ['name' => ['x']])->assertSessionHasErrors('name');
        $this->post('/habits', ['name' => str_repeat('я', 101)])->assertSessionHasErrors('name');
        $this->post('/habits', ['name' => str_repeat('я', 100)])->assertSessionHasNoErrors();

        $this->assertSame(1, Habit::count());
    }

    public function test_rejects_duplicates_ignoring_case_and_spaces(): void
    {
        $this->habit('Зарядка');

        foreach (['зарядка', 'ЗАРЯДКА', '  Зарядка ', "Зарядка\t"] as $dup) {
            $this->post('/habits', ['name' => $dup])->assertSessionHasErrors(['name' => 'Такая привычка уже есть.']);
        }
        $this->assertSame(1, Habit::count());
    }

    public function test_html_and_emoji_are_escaped(): void
    {
        $this->habit('<script>alert(1)</script> 🏃');

        $this->get('/')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; 🏃', false);
    }

    public function test_check_belongs_to_selected_day(): void
    {
        $habit = $this->habit();

        $this->post("/habits/{$habit->id}/toggle", ['date' => '2026-12-10'])
            ->assertRedirect('/?date=2026-12-10#habits')
            ->assertSessionHas('status', '«Зарядка» — отмечено за 10 декабря.');

        $this->get('/?date=2026-12-10')->assertSee('aria-pressed="true"', false);
        $this->get('/?date=2026-12-11')->assertSee('aria-pressed="false"', false)->assertDontSee('aria-pressed="true"', false);
        $this->get('/?date=2026-12-10')->assertSee('aria-pressed="true"', false);
    }

    public function test_second_toggle_unchecks_and_never_duplicates(): void
    {
        $habit = $this->habit();

        $this->post("/habits/{$habit->id}/toggle", ['date' => '2026-12-12']);
        $this->assertSame(1, HabitCheck::count());

        $this->post("/habits/{$habit->id}/toggle", ['date' => '2026-12-12'])
            ->assertSessionHas('status', 'Отметка «Зарядка» за 12 декабря снята.');
        $this->assertSame(0, HabitCheck::count());

        // Повторная вставка той же отметки на уровне БД игнорируется (UNIQUE).
        $this->post("/habits/{$habit->id}/toggle", ['date' => '2026-12-12']);
        \DB::table('habit_checks')->insertOrIgnore(['habit_id' => $habit->id, 'date' => '2026-12-12']);
        $this->assertSame(1, HabitCheck::count());
    }

    public function test_future_day_cannot_be_checked(): void
    {
        $habit = $this->habit();

        $this->post("/habits/{$habit->id}/toggle", ['date' => '2026-12-13'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'Нельзя отметить заранее'));
        $this->postJson("/habits/{$habit->id}/toggle", ['date' => '2026-12-13'])->assertStatus(422);

        $this->assertSame(0, HabitCheck::count());
        $this->get('/?date=2026-12-13')->assertSee('отметить заранее нельзя');
    }

    public function test_invalid_toggle_date_does_not_check_today(): void
    {
        $habit = $this->habit();

        foreach (['abc', '', '1900-01-01', null] as $date) {
            $this->post("/habits/{$habit->id}/toggle", ['date' => $date])->assertSessionHas('error');
        }
        $this->assertSame(0, HabitCheck::count());
    }

    public function test_stale_tab_on_deleted_habit_redirects_with_message(): void
    {
        $this->post('/habits/999/toggle', ['date' => '2026-12-12'])
            ->assertRedirect('/?date=2026-12-12#habits')
            ->assertSessionHas('error', 'Эта привычка уже удалена — список обновлён.');
        $this->delete('/habits/999', ['date' => '2026-12-12'])->assertSessionHas('error');
        $this->post('/habits/abc/toggle')->assertNotFound();
    }

    public function test_invisible_only_names_are_rejected(): void
    {
        foreach (["\u{200B}", "\u{200B}\u{FEFF}", "\u{00A0}\u{2003}", "\u{200D}"] as $name) {
            $this->post('/habits', ['name' => $name])->assertSessionHasErrors(['name' => 'Введите название привычки.']);
        }
        $this->post('/habits', ['name' => "Бег\u{200B}"])->assertSessionHasNoErrors();
        $this->post('/habits', ['name' => 'бег'])->assertSessionHasErrors(['name' => 'Такая привычка уже есть.']);
        $this->assertSame(1, Habit::count());
    }

    public function test_toggle_and_delete_keep_day_with_tampered_date(): void
    {
        $habit = $this->habit();

        $this->post("/habits/{$habit->id}/toggle", ['date' => ['x']])->assertSessionHas('error');
        $this->delete("/habits/{$habit->id}", ['date' => ['x']])->assertRedirect(route('dashboard').'#habits');
        $this->assertSame(0, Habit::count());
    }

    public function test_delete_removes_history_and_calendar_dots(): void
    {
        $habit = $this->habit();
        $this->post("/habits/{$habit->id}/toggle", ['date' => '2026-12-10']);
        $this->get('/')->assertSee('есть отметки"', false);

        $this->delete("/habits/{$habit->id}", ['date' => '2026-12-12'])
            ->assertRedirect('/?date=2026-12-12#habits')
            ->assertSessionHas('status', 'Привычка «Зарядка» и её история удалены.');

        $this->assertSame(0, Habit::count());
        $this->assertSame(0, HabitCheck::count());
        $this->get('/')->assertDontSee('есть отметки"', false)->assertSee('Привычек пока нет');
    }

    public function test_streak_and_history_shown(): void
    {
        $habit = $this->habit();
        foreach (['2026-12-10', '2026-12-11', '2026-12-12'] as $d) {
            $this->post("/habits/{$habit->id}/toggle", ['date' => $d]);
        }

        $this->get('/')->assertSee('серия: 3 дня')->assertSee('всего: 3');
        $this->get('/?date=2026-12-11')->assertSee('серия: 2 дня');
    }

    public function test_many_habits_render(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->post('/habits', ['name' => "Привычка {$i}"]);
        }

        $this->get('/')->assertOk()->assertSee('Привычка 25')->assertSee('overflow-y-auto', false);
    }
}
