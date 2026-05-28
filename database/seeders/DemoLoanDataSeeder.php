<?php

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoLoanDataSeeder extends Seeder
{
    public function run(LoanService $service): void
    {
        // Admin is seeded by UserSeeder; just make sure it exists for demo data.
        $admin = User::where('email', 'admin@example.com')->first();
        if (! $admin) {
            $admin = User::create([
                'name'           => 'Fund Admin',
                'email'          => 'admin@example.com',
                'password'       => Hash::make('password'),
                'is_admin'       => true,
                'employee_no'    => 'EMP-0001',
                'monthly_salary' => 5000,
            ]);
        }

        // Make John Receiver (id=1) an employee with contributions + an active loan
        $employee = User::find(1);
        if ($employee) {
            $employee->update([
                'employee_no' => 'EMP-1001',
                'monthly_salary' => 3000,
            ]);

            // 3 monthly contributions
            if ($employee->contributions()->count() === 0) {
                $service->contribute($employee, 200, 'monthly', 'Demo - Jan');
                $service->contribute($employee, 200, 'monthly', 'Demo - Feb');
                $service->contribute($employee, 200, 'monthly', 'Demo - Mar');
            }

            // One active loan with a partial repayment
            if ($employee->loans()->count() === 0) {
                $loan = $service->applyForLoan($employee, 500, 6, 'Demo: laptop purchase');
                $service->approveLoan($loan->refresh(), $admin, 'Auto-approved by demo seeder');
                $service->disburseLoan($loan->refresh());
                $service->recordRepayment($loan->refresh(), 100, 'First installment');
            }
        }

        // Give Angel Michael some contributions too
        $angel = User::find(2);
        if ($angel) {
            $angel->update(['employee_no' => 'EMP-1002', 'monthly_salary' => 3500]);
            if ($angel->contributions()->count() === 0) {
                $service->contribute($angel, 150, 'monthly', 'Demo');
                $service->contribute($angel, 150, 'monthly', 'Demo');
            }
        }

        // One pending application from a factory user so admin queue is not empty
        $other = User::where('id', '>', 2)->whereDoesntHave('loans')->first();
        if ($other) {
            $other->update(['employee_no' => 'EMP-' . str_pad((string) $other->id, 4, '0', STR_PAD_LEFT)]);
            $service->contribute($other, 300, 'monthly', 'Demo');
            $service->applyForLoan($other, 600, 12, 'Demo pending: medical bills');
        }
    }
}
