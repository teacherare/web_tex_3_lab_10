<?php

namespace Database\Factories;

use App\Models\ScientificMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScientificMetric>
 */
class ScientificMetricFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'platform' => 'scopus',
            'profile_url' => 'https://www.scopus.com/authid/detail.uri?authorId=123',
            'documents_count' => fake()->numberBetween(0, 100),
            'citations_count' => fake()->numberBetween(0, 1000),
            'h_index' => fake()->numberBetween(0, 50),
            'i10_index' => null,
            'yearly_citations' => null,
            'metrics_date' => fake()->date(),
            'is_active' => false,
        ];
    }
}
