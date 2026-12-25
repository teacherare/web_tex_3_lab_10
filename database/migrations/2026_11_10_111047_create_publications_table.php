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
        Schema::create('publications', function (Blueprint $table) {
            $table->id();

            $table->string('category', 50)
                ->default('international_journal')
                ->index();

            // Ilmiy ish nomi ayrim hollarda 255 belgidan uzun bo‘lishi mumkin
            $table->text('title');

            $table->text('abstract')->nullable();

            // Mualliflar soni ko‘p bo‘lishi mumkin
            $table->text('authors')->nullable();

            $table->string('source', 500)->nullable();

            $table->year('year')
                ->nullable()
                ->index();

            $table->string('academic_year', 20)->nullable();

            // "47-59", "263", "S12-S20" kabi qiymatlarni ham saqlash uchun string
            $table->string('pages', 50)->nullable();

            $table->string('doi', 255)->nullable();

            $table->string('language', 50)->nullable();

            // Serverdagi fayl manzillari
            $table->string('pdf_file')->nullable();
            $table->string('word_file')->nullable();
            $table->string('translation_file')->nullable();

            $table->string('indexed_database', 100)->nullable();

            // Citation juda uzun bo‘lishi mumkin
            $table->text('citation')->nullable();

            $table->string('citation_format', 50)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};
