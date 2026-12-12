<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Catalog Admin',
                'email' => 'admin@catalog.test',
                'password_hash' => Hash::make('Password123!'),
            ],
            [
                'name' => 'Editorial Staff',
                'email' => 'editor@catalog.test',
                'password_hash' => Hash::make('Password123!'),
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
