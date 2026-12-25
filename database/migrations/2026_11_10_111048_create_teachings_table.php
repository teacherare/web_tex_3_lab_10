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
        Schema::create('teachings', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)
                ->default('main')
                ->index();
            $table->string('subject_name', 255);
            // Fanning card qismida ko‘rsatiladigan rasm
            $table->string('card_image')->nullable();
            $table->text('short_description')->nullable();
            // Batafsil fan sahifasi uchun katta matn
            $table->longText('full_description')->nullable();
            // Har bir video yoki havola yangi qatorda yozilishi mumkin
            $table->text('video_lessons')->nullable();
            // Bir fan uchun bir nechta fayl manzili saqlanadi
            $table->json('textbook_files')->nullable();
            $table->json('book_files')->nullable();
            $table->json('presentation_files')->nullable();
            $table->json('additional_files')->nullable();
            $table->text('additional_material_links')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teachings');
    }
};
