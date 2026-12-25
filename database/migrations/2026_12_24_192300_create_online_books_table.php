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
        Schema::create('online_books', function (Blueprint $table) {
            $table->id();
            $table->string('title', 500);
            $table->text('authors')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('store_name')->nullable();
            $table->string('book_url', 2048);
            $table->json('translations')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('online_books');
    }
};
