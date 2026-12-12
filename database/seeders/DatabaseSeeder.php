<?php

namespace Database\Seeders;

use App\Models\NewsSource;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Справочные данные приложения. Состояние пользователя (профиль, привычки…) не сидится.
     */
    public function run(): void
    {
        NewsSource::syncFromConfig();
    }
}
