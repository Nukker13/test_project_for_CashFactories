<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Карта дня (D13): одна на дату, фиксируется вместе с положением (прямое/перевёрнутое).
        Schema::create('tarot_draws', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('card_key', 20);
            $table->boolean('reversed');
            $table->timestamp('drawn_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarot_draws');
    }
};
