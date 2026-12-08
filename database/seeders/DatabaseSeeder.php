<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed fictional demo accounts. Every account's password is "password".
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Alex Rivera',
            'email' => 'alex@example.com',
        ]);

        User::factory()->create([
            'name' => 'Sam Patel',
            'email' => 'sam@example.com',
        ]);

        User::factory()->agent()->create([
            'name' => 'Morgan Lee',
            'email' => 'agent@example.com',
        ]);
    }
}
