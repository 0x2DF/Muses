<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // The seeded admin has a well-known password, so it must never reach production.
        if (app()->isProduction()) {
            $this->command->warn('Sample data is not seeded in production.');

            return;
        }

        User::factory()->admin()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]);

        // These hold real data and are not committed, so a fresh clone has none of them.
        $this->call(array_values(array_filter([
            'Database\\Seeders\\ProjectSeeder',
            'Database\\Seeders\\ServiceSeeder',
        ], class_exists(...))));
    }
}
