<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Initial Plain Text Password for both accounts: password123
        $defaultPassword = 'password123';

        User::updateOrCreate(
            ['email' => 'abuadam@salon.local'],
            [
                'name' => 'ابو آدم',
                'password' => bcrypt($defaultPassword),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'abumalek@salon.local'],
            [
                'name' => 'ابو مالك',
                'password' => bcrypt($defaultPassword),
                'email_verified_at' => now(),
            ]
        );
    }
}
