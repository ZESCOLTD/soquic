<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'id' => 1,
            'name' => 'John Receiver',
            'email' => 'receiver@example.com',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'id' => 2,
            'name' => 'Angel Michael',
            'email' => 'angel@example.com',
            'password' => Hash::make('password'),
        ]);

        User::factory(8)->create();
    }
}
