<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Привычка — постоянная сущность (D11); дубли по нормализованному имени запрещены (D16).
        Schema::create('habits', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('name_normalized', 100)->unique();
            $table->timestamps();
        });

        // Отметка выполнения за конкретный день; UNIQUE защищает от дублей при двойном клике.
        Schema::create('habit_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('habit_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->timestamp('created_at')->nullable();
            $table->unique(['habit_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habit_checks');
        Schema::dropIfExists('habits');
    }
};
