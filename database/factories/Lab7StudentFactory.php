<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class Lab7StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(['bachelor', 'master', 'other']),
            'name' => fake()->name(),
            'short_description' => fake()->sentence(),
            'profile_description' => fake()->paragraph(3),
            'status' => 'pending',
        ];
    }
}
