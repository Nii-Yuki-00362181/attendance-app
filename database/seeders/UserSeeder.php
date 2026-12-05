<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => '山田 太郎',
            'email' => 'user1@example.com',
        ]);

        User::factory()->create([
            'name' => '佐藤 花子',
            'email' => 'user2@example.com',
        ]);

        User::factory()->admin()->create([
            'name' => '鈴木 一郎',
            'email' => 'user3@example.com',
        ]);
    }
}
