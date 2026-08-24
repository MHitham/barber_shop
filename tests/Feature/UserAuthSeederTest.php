<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAuthSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_abu_adam_and_abu_malek(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 2);

        $this->assertDatabaseHas('users', [
            'name' => 'ابو آدم',
            'email' => 'abuadam@salon.local',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'ابو مالك',
            'email' => 'abumalek@salon.local',
        ]);

        // Verify login with seeded credentials
        $this->assertTrue(auth()->attempt([
            'email' => 'abuadam@salon.local',
            'password' => 'password123',
        ]));

        $this->assertTrue(auth()->attempt([
            'email' => 'abumalek@salon.local',
            'password' => 'password123',
        ]));
    }

    public function test_dashboard_requires_authentication(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_database_seeder_does_not_overwrite_existing_user_passwords(): void
    {
        // First seeding creates users
        $this->seed(DatabaseSeeder::class);

        // User changes password
        $user = User::where('email', 'abuadam@salon.local')->first();
        $user->password = bcrypt('new_custom_password');
        $user->save();

        // Re-run seeder
        $this->seed(DatabaseSeeder::class);

        // Verify custom password is kept and not overwritten
        $this->assertTrue(auth()->attempt([
            'email' => 'abuadam@salon.local',
            'password' => 'new_custom_password',
        ]));

        $this->assertFalse(auth()->attempt([
            'email' => 'abuadam@salon.local',
            'password' => 'password123',
        ]));
    }
}
