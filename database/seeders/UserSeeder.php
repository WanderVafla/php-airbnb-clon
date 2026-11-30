<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Seed the administrator from .env plus regular users.
     */
    public function run(): void
    {
        $adminEmail = config('admin.email');
        $adminPassword = config('admin.password');

        if (blank($adminEmail) || blank($adminPassword)) {
            throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env before seeding.');
        }

        User::factory()->admin()->create([
            'first_name' => 'Admin',
            'last_name' => 'Admin',
            'email' => $adminEmail,
            'password' => $adminPassword,
        ]);

        User::factory()->count(10)->create();
    }
}
