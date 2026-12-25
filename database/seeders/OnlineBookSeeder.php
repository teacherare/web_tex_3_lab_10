<?php

namespace Database\Seeders;

use App\Models\OnlineBook;
use Illuminate\Database\Seeder;

class OnlineBookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        OnlineBook::factory()->count(3)->sequence(
            ['sort_order' => 1],
            ['sort_order' => 2],
            ['sort_order' => 3],
        )->create();
    }
}
