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
        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)
                ->default('main')
                ->index();
            $table->string('organization', 255);
            $table->string('position', 255);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            // true bo‘lsa faoliyat hozir ham davom etmoqda
            $table->boolean('is_current')
                ->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('experiences');
    }
};
