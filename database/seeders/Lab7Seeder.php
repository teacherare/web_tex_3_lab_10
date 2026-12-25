<?php

namespace Database\Seeders;

use Database\Factories\Lab7MessageFactory;
use Database\Factories\Lab7EvaluationFactory;
use Database\Factories\Lab7StudentFactory;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class Lab7Seeder extends Seeder
{
    public function run(): void
    {
        // Faqat alohida sinov muhitida ishlashga ruxsat beriladi.
        if (!app()->environment('lab7') ||
            DB::connection()->getDriverName() !== 'mysql' ||
            DB::selectOne('SELECT DATABASE() AS db')->db !== 'portfolio_lab7') {
            throw new RuntimeException('Lab7Seeder requires the lab7 environment and portfolio_lab7 database.');
        }

        // Oldingi ma'lumotlarni o'chirmaslik va takroran ko'paytirmaslik.
        foreach (['messages', 'website_evaluations', 'users', 'students'] as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException("Table {$table} is not empty. No records were added.");
            }
        }

        DB::transaction(function () {
            for ($i = 0; $i < 20; $i++) {
                Lab7MessageFactory::new()->count(500)->create();
            }

            for ($i = 0; $i < 2; $i++) {
                Lab7EvaluationFactory::new()->count(500)->create();
            }

            // Sinov foydalanuvchilari faol emas va login uchun ishlatilmaydi.
            $users = UserFactory::new()->count(200)->create([
                'role' => 'standard_user',
                'is_active' => false,
                'password' => Hash::make(Str::random(64)),
                'remember_token' => null,
            ]);

            foreach ($users as $user) {
                Lab7StudentFactory::new()->create([
                    'user_id' => $user->id,
                    'name' => $user->name,
                ]);
            }
        });
    }
}
