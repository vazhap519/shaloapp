<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'vazhapankvelashvili1@gmail.com'],
            [
                'name' => 'Vazha Pankvelashvili',
                'password' => Hash::make('1234567890'),
                'email_verified_at' => now(),
            ]
        );
    }
}
