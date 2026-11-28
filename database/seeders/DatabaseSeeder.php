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
        User::updateOrCreate(
            ['email' => env('OWNER_EMAIL', 'owner@myai.local')],
            [
                'name' => 'Owner',
                'password' => env('OWNER_PASSWORD', 'assistant123'),
            ]
        );
    }
}
