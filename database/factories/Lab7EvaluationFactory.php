<?php

namespace Database\Factories;

use App\Models\WebsiteEvaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

class Lab7EvaluationFactory extends Factory
{
    protected $model = WebsiteEvaluation::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-2 years', 'now');

        return [
            'name' => fake()->name(),
            'contact_info' => fake()->safeEmail(),
            'user_level' => fake()->numberBetween(1, 3),
            'evaluation_sections' => fake()->randomElements(
                ['1', '2', '3'], fake()->numberBetween(1, 3)
            ),
            'feedback' => fake()->paragraph(3),
            'content_rating' => fake()->numberBetween(0, 100),
            'design_rating' => fake()->numberBetween(0, 100),
            'functionality_rating' => fake()->numberBetween(0, 100),
            'status' => fake()->randomElement(['new', 'read', 'needs_reply']),
            'created_at' => $date,
            'updated_at' => $date,
        ];
    }
}
