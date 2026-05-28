<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Seed demo employees first so they get ids 1 and 2
        // (DemoLoanDataSeeder looks them up by id).
        User::updateOrCreate(
            ['email' => 'receiver@example.com'],
            ['id' => 1, 'name' => 'John Receiver', 'password' => Hash::make('password')]
        );

        User::updateOrCreate(
            ['email' => 'angel@example.com'],
            ['id' => 2, 'name' => 'Angel Michael', 'password' => Hash::make('password')]
        );

        // Super user — full access, including managing other admins.
        User::updateOrCreate(
            ['email' => 'super@example.com'],
            [
                'name'           => 'Super User',
                'password'       => Hash::make('password'),
                'is_super'       => true,
                'is_admin'       => true,
                'employee_no'    => 'EMP-0000',
                'monthly_salary' => 8000,
            ]
        );

        // Fund administrator.
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'           => 'Fund Admin',
                'password'       => Hash::make('password'),
                'is_admin'       => true,
                'employee_no'    => 'EMP-0001',
                'monthly_salary' => 5000,
            ]
        );

        if (User::count() < 12) {
            User::factory(8)->create();
        }
    }
}
