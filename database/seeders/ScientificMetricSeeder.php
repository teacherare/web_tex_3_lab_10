<?php

namespace Database\Seeders;

use App\Models\ScientificMetric;
use Illuminate\Database\Seeder;

class ScientificMetricSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (ScientificMetric::PLATFORMS as $platform) {
            ScientificMetric::query()->firstOrCreate(
                ['platform' => $platform],
                ['is_active' => false],
            );
        }
    }
}
