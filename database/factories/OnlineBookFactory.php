<?php

namespace Database\Factories;

use App\Models\OnlineBook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OnlineBook>
 */
class OnlineBookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'authors' => fake()->name(),
            'store_name' => 'Example Books',
            'book_url' => 'https://books.example/product/'.fake()->uuid(),
            'description' => fake()->paragraph(),
            'is_active' => false,
        ];
    }
}
