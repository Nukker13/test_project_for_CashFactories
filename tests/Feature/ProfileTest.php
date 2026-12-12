<?php

namespace Tests\Feature;

use App\Models\Profile;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileTest extends TestCase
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

    public function test_empty_database_shows_onboarding(): void
    {
        $this->get('/')->assertOk()->assertSee('Заполнить профиль');
        $this->get('/profile')->assertOk()->assertSee('Давайте познакомимся');
    }

    public function test_saves_profile_and_shows_age_and_sign(): void
    {
        $this->post('/profile', ['birth_date' => '1990-03-21', 'interests' => ['tech', 'science']])
            ->assertRedirect('/')
            ->assertSessionHas('status');

        $profile = Profile::current();
        $this->assertSame('1990-03-21', $profile->birth_date->format('Y-m-d'));
        $this->assertSame(['tech', 'science'], $profile->interests);
        $this->assertSame(36, $profile->age());

        $this->get('/')->assertSee('Овен')->assertSee('36 лет')->assertDontSee('Заполнить профиль');
    }

    public function test_update_keeps_single_row_and_reports_interest_change(): void
    {
        $this->post('/profile', ['birth_date' => '1990-03-21', 'interests' => ['tech']]);
        $this->post('/profile', ['birth_date' => '1990-03-21', 'interests' => ['sport']])
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'пересчитана'));
        $this->post('/profile', ['birth_date' => '1990-03-21', 'interests' => ['sport']])
            ->assertSessionHas('status', 'Профиль сохранён.');

        $this->assertSame(1, Profile::count());
        $this->assertSame(['sport'], Profile::current()->interests);
    }

    public function test_no_interests_and_all_interests_are_allowed(): void
    {
        $this->post('/profile', ['birth_date' => '1990-01-01'])->assertSessionHasNoErrors();
        $this->assertSame([], Profile::current()->interests);

        $all = array_keys(require app_path('Data/topics.php'));
        $this->post('/profile', ['birth_date' => '1990-01-01', 'interests' => array_reverse($all)])->assertSessionHasNoErrors();
        $this->assertSame($all, Profile::current()->interests);
    }

    #[DataProvider('invalidDates')]
    public function test_rejects_invalid_birth_date(mixed $value, string $messagePart): void
    {
        $this->from('/profile')
            ->post('/profile', ['birth_date' => $value, 'interests' => ['tech']])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('birth_date');

        $this->assertStringContainsString($messagePart, session('errors')->first('birth_date'));

        $this->assertNull(Profile::current());
    }

    public static function invalidDates(): array
    {
        return [
            'empty' => ['', 'Укажите'],
            'missing' => [null, 'Укажите'],
            'garbage' => ['abc', 'существующую'],
            'apr 31' => ['1990-04-31', 'существующую'],
            'feb 30' => ['1990-02-30', 'существующую'],
            'feb 29 non-leap' => ['1990-02-29', 'существующую'],
            'wrong format' => ['21.03.1990', 'существующую'],
            'no padding' => ['1990-3-1', 'существующую'],
            'array injection' => [['1990-01-01'], 'существующую'],
            'sql-ish' => ["1990-01-01' OR 1=1", 'существующую'],
            'future' => ['2026-12-13', 'будущем'],
            'turns 18 tomorrow' => ['2008-12-13', 'выходит 17'],
            'ninety one' => ['1935-12-12', 'выходит 91'],
            'zero year' => ['0000-01-01', 'существующую'],
        ];
    }

    #[DataProvider('validBoundaryDates')]
    public function test_accepts_boundary_ages(string $value): void
    {
        $this->post('/profile', ['birth_date' => $value])->assertSessionHasNoErrors();
    }

    public static function validBoundaryDates(): array
    {
        return [
            '18 today' => ['2008-12-12'],
            '90 today' => ['1936-12-12'],
            '90, day before 91' => ['1935-12-13'],
            'feb 29 leap' => ['2000-02-29'],
        ];
    }

    public function test_feb29_born_turns_18_on_feb28(): void
    {
        CarbonImmutable::setTestNow('2026-02-28 10:00:00');
        $this->post('/profile', ['birth_date' => '2008-02-29'])->assertSessionHasNoErrors();

        Profile::query()->delete();
        CarbonImmutable::setTestNow('2026-02-27 23:00:00');
        $this->post('/profile', ['birth_date' => '2008-02-29'])->assertSessionHasErrors('birth_date');
    }

    public function test_interests_survive_failed_validation(): void
    {
        $this->from('/profile')->post('/profile', ['_form' => 'profile', 'birth_date' => '', 'interests' => ['games', 'culture']]);

        $this->get('/profile')
            ->assertSee('value="games" checked', false)
            ->assertSee('value="culture" checked', false)
            ->assertSee('Укажите дату рождения.');
    }

    public function test_tampered_array_values_do_not_break_form(): void
    {
        $this->from('/profile')->post('/profile', ['_form' => 'profile', 'birth_date' => ['x'], 'interests' => [['nested']]])
            ->assertSessionHasErrors(['birth_date', 'interests.0']);

        $this->get('/profile')->assertOk()->assertSee('существующую дату');
    }

    public function test_double_submit_keeps_single_profile_row(): void
    {
        $this->post('/profile', ['birth_date' => '1990-01-01']);
        $this->post('/profile', ['birth_date' => '1990-01-01']);

        $this->assertSame(1, Profile::count());
        $this->assertSame(1, Profile::current()->id);
    }

    public function test_age_plural_in_header(): void
    {
        $this->post('/profile', ['birth_date' => '2005-12-12']);

        $this->get('/')->assertSee('21 год')->assertDontSee('21 лет');
    }

    public function test_rejects_unknown_interest(): void
    {
        $this->post('/profile', ['birth_date' => '1990-01-01', 'interests' => ['tech', 'astrology']])
            ->assertSessionHasErrors('interests.1');
        $this->post('/profile', ['birth_date' => '1990-01-01', 'interests' => 'tech'])
            ->assertSessionHasErrors('interests');

        $this->assertNull(Profile::current());
    }
}
