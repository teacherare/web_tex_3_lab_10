<?php

namespace Database\Factories;

use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

class Lab7MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-2 years', 'now');

        return [
            'ism' => fake()->firstName(),
            'fam' => fake()->lastName(),
            'aloqa' => fake()->randomElement([
                'Student', 'Colleague', 'Collaborating Researcher', 'Researcher', 'Other'
            ]),
            'email' => fake()->safeEmail(),
            'ij_tarmoq_turi' => 'Other',
            'ij_tarmoq_manzili' => 'https://example.com/profile',
            'xabar' => fake()->paragraph(3),
            'status' => fake()->randomElement([
                'new', 'read', 'read', 'needs_reply'
            ]),
            'created_at' => $date,
            'updated_at' => $date,
        ];
    }
}