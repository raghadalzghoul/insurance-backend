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
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Raghad Manager', 'email' => 'manager@agency.test',
            'password' => 'password', 'role' => 'manager',
        ]);
        User::factory()->create([
            'name' => 'Ahmad Agent', 'email' => 'agent1@agency.test',
            'password' => 'password', 'role' => 'agent',
        ]);
        User::factory()->create([
            'name' => 'Mohammad Agent', 'email' => 'agent2@agency.test',
            'password' => 'password', 'role' => 'agent',
        ]);
    }
}
