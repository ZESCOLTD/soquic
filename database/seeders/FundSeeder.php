<?php

namespace Database\Seeders;

use App\Models\Fund;
use Illuminate\Database\Seeder;

class FundSeeder extends Seeder
{
    public function run(): void
    {
        Fund::firstOrCreate(
            ['name' => 'Employee Revolving Fund'],
            [
                'default_interest_rate' => 10.00,
                'max_term_months' => 24,
                'max_multiple_of_contribution' => 3.00,
            ]
        );
    }
}
