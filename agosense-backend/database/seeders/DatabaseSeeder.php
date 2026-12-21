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
        User::firstOrCreate(
            ['email' => 'admin@agosense.com'],
            [
                'name' => 'Admin Official',
                'password' => bcrypt('Agosense_11'),
                'role' => 'admin',
                'is_approved' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'viewer@agosense.com'],
            [
                'name' => 'Viewer Demo',
                'password' => bcrypt('Agosense_Viewer1'),
                'role' => 'viewer',
                'is_approved' => true,
            ]
        );
    }
}