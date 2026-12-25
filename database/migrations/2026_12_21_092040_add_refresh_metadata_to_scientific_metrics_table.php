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
        Schema::table('scientific_metrics', function (Blueprint $table) {
            $table->string('verified_profile_identifier', 160)->nullable()->after('profile_url');
            $table->string('refresh_status', 32)->default('not_checked')->after('verified_profile_identifier');
            $table->timestamp('last_attempted_at')->nullable()->after('refresh_status');
            $table->timestamp('last_successful_at')->nullable()->after('last_attempted_at');
            $table->text('last_error')->nullable()->after('last_successful_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scientific_metrics', function (Blueprint $table) {
            $table->dropColumn([
                'verified_profile_identifier',
                'refresh_status',
                'last_attempted_at',
                'last_successful_at',
                'last_error',
            ]);
        });
    }
};
