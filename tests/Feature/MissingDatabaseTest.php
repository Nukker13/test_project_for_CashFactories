<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MissingDatabaseTest extends TestCase
{
    public function test_missing_tables_show_instructions_not_stack_trace(): void
    {
        // Без RefreshDatabase: в :memory: таблиц нет — как после удаления файла SQLite.
        $this->assertFalse(Schema::hasTable('profiles'));

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('База данных не готова')
            ->assertSee('php artisan migrate --seed')
            ->assertDontSee('QueryException');
    }

    public function test_missing_sqlite_file_shows_instructions(): void
    {
        config(['database.connections.sqlite.database' => storage_path('framework/testing/missing-'.uniqid().'.sqlite')]);
        app('db')->purge('sqlite');

        $this->get('/')->assertStatus(503)->assertSee('База данных не готова');
    }
}
