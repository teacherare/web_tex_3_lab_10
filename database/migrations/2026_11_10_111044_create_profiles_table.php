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
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150)->nullable();
            $table->string('position', 255)->nullable();
            $table->string('phone', 30)->nullable();
            // Rasmning o‘zi emas, storage dagi manzili saqlanadi
            $table->string('photo')->nullable();
            $table->string('student_email', 255)->nullable();
            $table->string('research_email', 255)->nullable();
            $table->string('university_email', 255)->nullable();
            $table->text('short_intro')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
