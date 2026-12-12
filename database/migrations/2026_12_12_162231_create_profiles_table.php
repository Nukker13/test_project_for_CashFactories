<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Один локальный пользователь (D1) — в таблице не больше одной строки.
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->date('birth_date');
            $table->json('interests'); // slug-и тем из app/Data/topics.php
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
