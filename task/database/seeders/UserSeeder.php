<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Faker\Factory as Faker;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Log::info('Starting UserSeeder');

        $faker = Faker::create();

        // Create Super Admin
        $admin = User::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'mobile_number' => '+1234567890',
            'password' => Hash::make('password123'),
            'is_admin' => true,
            'is_active' => true,
            'email_verified_at' => now(),
            'mobile_verified_at' => now(),
        ]);

        Log::info('Super Admin created', ['admin_id' => $admin->id, 'email' => $admin->email]);

        // Create Additional Admin
        $admin2 = User::create([
            'username' => 'admin2',
            'email' => 'admin2@example.com',
            'mobile_number' => '+1234567891',
            'password' => Hash::make('password123'),
            'is_admin' => true,
            'is_active' => true,
            'email_verified_at' => now(),
            'mobile_verified_at' => now(),
        ]);

        Log::info('Second Admin created', ['admin_id' => $admin2->id, 'email' => $admin2->email]);

        // Create Test Users
        $testUsers = [
            [
                'username' => 'john_doe',
                'email' => 'john@example.com',
                'mobile_number' => '+1987654321',
                'password' => Hash::make('password123'),
                'is_admin' => false,
                'is_active' => true,
                'email_verified_at' => now(),
                'mobile_verified_at' => now(),
            ],
            [
                'username' => 'jane_smith',
                'email' => 'jane@example.com',
                'mobile_number' => '+1987654322',
                'password' => Hash::make('password123'),
                'is_admin' => false,
                'is_active' => true,
                'email_verified_at' => now(),
                'mobile_verified_at' => now(),
            ],
            [
                'username' => 'mike_wilson',
                'email' => 'mike@example.com',
                'mobile_number' => '+1987654323',
                'password' => Hash::make('password123'),
                'is_admin' => false,
                'is_active' => false, // Inactive user for testing
                'email_verified_at' => now(),
                'mobile_verified_at' => now(),
            ],
        ];

        foreach ($testUsers as $userData) {
            $user = User::create($userData);
            Log::info('Test user created', ['user_id' => $user->id, 'username' => $user->username]);
        }

        // Create Random Users
        for ($i = 1; $i <= 15; $i++) {
            $user = User::create([
                'username' => $faker->unique()->userName,
                'email' => $faker->unique()->safeEmail,
                'mobile_number' => $faker->unique()->phoneNumber,
                'password' => Hash::make('password123'),
                'is_admin' => false,
                'is_active' => $faker->boolean(85), // 85% active users
                'email_verified_at' => $faker->boolean(70) ? now() : null,
                'mobile_verified_at' => $faker->boolean(60) ? now() : null,
                'created_at' => $faker->dateTimeBetween('-6 months', 'now'),
                'updated_at' => now(),
            ]);

            if ($i % 5 === 0) {
                Log::info('Random users batch created', ['batch_end' => $i]);
            }
        }

        $totalUsers = User::count();
        $totalAdmins = User::where('is_admin', true)->count();
        $totalActiveUsers = User::where('is_active', true)->count();

        Log::info('UserSeeder completed', [
            'total_users' => $totalUsers,
            'total_admins' => $totalAdmins,
            'active_users' => $totalActiveUsers,
            'inactive_users' => $totalUsers - $totalActiveUsers
        ]);

        // Output summary to console
        $this->command->info("UserSeeder Summary:");
        $this->command->info("- Total users created: {$totalUsers}");
        $this->command->info("- Admins: {$totalAdmins}");
        $this->command->info("- Active users: {$totalActiveUsers}");
        $this->command->info("- Inactive users: " . ($totalUsers - $totalActiveUsers));
        $this->command->info("\nDefault Admin Credentials:");
        $this->command->info("Email: admin@example.com");
        $this->command->info("Password: password123");
    }
}