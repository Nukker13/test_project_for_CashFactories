<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_opens_on_empty_database(): void
    {
        $this->get('/')->assertOk()->assertSee('Мой день');
    }

    public function test_app_timezone_is_moscow(): void
    {
        $this->assertSame('Europe/Moscow', config('app.timezone'));
    }
}
