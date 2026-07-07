<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Creates a single demo account for reviewers to log in with. Idempotent,
     * so running the seeder more than once won't fail on the unique email.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'reviewer@example.com'],
            [
                'name' => 'Demo Reviewer',
                'password' => Hash::make('password'),
            ],
        );
    }
}
