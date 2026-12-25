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
        Schema::create('scientific_metrics', function (Blueprint $table) {
            $table->id();
            $table->enum('platform', [
                'scopus',
                'google_scholar',
                'web_of_science',
            ])->unique();
            $table->string('profile_url', 2048)->nullable();
            $table->unsignedInteger('documents_count')->nullable();
            $table->unsignedInteger('citations_count')->nullable();
            $table->unsignedInteger('h_index')->nullable();
            $table->unsignedInteger('i10_index')->nullable();
            $table->json('yearly_citations')->nullable();
            $table->date('metrics_date')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scientific_metrics');
    }
};
