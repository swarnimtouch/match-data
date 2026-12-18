<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->string('doctor_name', 150);
            $table->string('mobile_number', 15)->index();
            $table->string('degree', 150);
            $table->string('city', 120);
            $table->unsignedInteger('score')->nullable();
            $table->unsignedInteger('attempts')->nullable();
            $table->unsignedInteger('time_taken_seconds')->nullable();
            $table->timestamp('game_completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
