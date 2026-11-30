<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed one known admin plus regular users.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'email' => 'test@example.com',
        ]);

        User::factory()->count(10)->create();
    }
}
