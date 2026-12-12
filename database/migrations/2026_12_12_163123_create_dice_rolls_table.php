<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Лог бросков D20 (D14): перебрасывать можно, каждый бросок сохраняется.
        Schema::create('dice_rolls', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->unsignedTinyInteger('value');
            $table->timestamp('rolled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dice_rolls');
    }
};
