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
        $this->call(RoleSeeder::class);

        // У пользователя ровно одна роль; тестовому — admin, чтобы с него
        // можно было управлять ролями через API.
        User::factory()->role('admin')->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
