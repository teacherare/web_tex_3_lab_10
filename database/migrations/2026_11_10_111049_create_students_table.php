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
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)
                ->default('bachelor')
                ->index();
            $table->string('name', 150);
            // Students sahifasidagi card uchun
            $table->string('card_photo')->nullable();
            // See profile ochilgandagi alohida rasm uchun
            $table->string('profile_photo')->nullable();
            // Card ostida ko‘rsatiladigan qisqa matn
            $table->text('short_description')->nullable();
            // See profile sahifasidagi batafsil ma’lumot
            $table->longText('profile_description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
