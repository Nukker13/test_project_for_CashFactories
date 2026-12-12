<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Лог сигналов адаптации: одна отметка на новость (повтор = отмена, смена = пересчёт).
        // Тема и слова копируются в отметку, чтобы веса пересчитывались и после удаления старой новости из кэша.
        Schema::create('news_feedback', function (Blueprint $table) {
            $table->id();
            $table->string('news_uid', 40)->unique();
            $table->foreignId('news_item_id')->nullable()->constrained('news_items')->nullOnDelete();
            $table->string('title', 500);
            $table->string('topic', 40);
            $table->json('keywords');
            $table->tinyInteger('value'); // +1 интересно, −1 не интересно
            $table->timestamps();
        });

        // Материализованные выученные веса — всегда пересчитываются из news_feedback целиком.
        Schema::create('adaptation_weights', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10); // topic | keyword
            $table->string('key', 60);
            $table->float('weight');
            $table->unsignedInteger('likes')->default(0);
            $table->unsignedInteger('dislikes')->default(0);
            $table->unique(['kind', 'key']);
        });

        // Начальные параметры модели (из config/adaptation.php).
        Schema::create('adaptation_settings', function (Blueprint $table) {
            $table->string('key', 40)->primary();
            $table->float('value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adaptation_settings');
        Schema::dropIfExists('adaptation_weights');
        Schema::dropIfExists('news_feedback');
    }
};
