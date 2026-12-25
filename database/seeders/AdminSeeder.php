<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('role', 'admin')->exists()) {
            $this->command->warn('Administrator already exists.');
            return;
        }

        $data = Validator::make([
            'name' => $this->command->ask('Administrator name'),
            'username' => $this->command->ask('Username'),
            'email' => $this->command->ask('Email'),
            'password' => $this->command->secret('Password'),
        ], [
            'name' => 'required|string|max:100',
            'username' => 'required|alpha_dash:ascii|min:2|max:50|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:12|max:72',
        ])->validate();

        $user = new User($data);

        $user->forceFill([
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make($data['password'])
        ])->save();

        $this->command->info('Administrator created.');
    }
}