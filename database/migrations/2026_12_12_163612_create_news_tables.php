<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Источники и статус последней загрузки (для сообщения «Источник X недоступен», L5).
        Schema::create('news_sources', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name');
            $table->string('url', 500);
            $table->string('topic', 40)->nullable(); // null — общая лента
            $table->timestamp('last_fetched_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->string('last_status', 10)->nullable(); // ok | error
            $table->string('last_error', 500)->nullable();
            $table->unsignedInteger('items_count')->default(0);
        });

        // Кэш реальных новостей из RSS. uid = sha1 нормализованной ссылки — дубли между лентами не создаются.
        Schema::create('news_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('news_sources')->cascadeOnDelete();
            $table->string('uid', 40)->unique();
            $table->string('title_hash', 40)->index();
            $table->string('title', 500);
            $table->string('link', 1000);
            $table->text('summary')->nullable();
            $table->json('categories');
            $table->string('topic', 40)->index();
            $table->json('keywords');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('fetched_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_items');
        Schema::dropIfExists('news_sources');
    }
};
