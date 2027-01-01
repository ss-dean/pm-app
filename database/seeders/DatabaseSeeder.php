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
        // One demo user per role for Part 2 (Users & Roles)
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'role' => User::ROLE_ADMIN,
        ]);

        User::factory()->create([
            'name' => 'PM User',
            'email' => 'pm@example.com',
            'role' => User::ROLE_PM,
        ]);

        User::factory()->create([
            'name' => 'Product Owner User',
            'email' => 'po@example.com',
            'role' => User::ROLE_PRODUCT_OWNER,
        ]);

        User::factory()->create([
            'name' => 'Developer User',
            'email' => 'dev@example.com',
            'role' => User::ROLE_DEVELOPER,
        ]);

        User::factory()->create([
            'name' => 'QA User',
            'email' => 'qa@example.com',
            'role' => User::ROLE_QA,
        ]);

        $this->call(ProjectSeeder::class);
        $this->call(BacklogSeeder::class);
    }
}
