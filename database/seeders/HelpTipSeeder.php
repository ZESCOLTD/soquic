<?php

namespace Database\Seeders;

use App\Models\HelpTip;
use Illuminate\Database\Seeder;

class HelpTipSeeder extends Seeder
{
    public function run(): void
    {
        $tips = [
            [
                'page' => 'loans.dashboard',
                'title' => 'Welcome to the Employee Loan Fund',
                'body' => "Your contributions feed a shared pool that funds loans for all employees. "
                    . "The more you contribute, the more you (and your colleagues) can borrow. "
                    . "Use the buttons above to contribute or apply for a loan.",
                'variant' => 'info',
            ],
            [
                'page' => 'loans.contribute',
                'title' => 'How contributions work',
                'body' => "Pick \"Monthly\" for your regular payroll deduction, or \"Voluntary\" for a one-off top-up. "
                    . "Every contribution increases both your personal balance and your maximum borrowable amount "
                    . "(currently 3× your contributions).",
                'variant' => 'success',
            ],
            [
                'page' => 'loans.apply',
                'title' => 'Before you apply',
                'body' => "You can only have one open loan at a time. The repayment preview on the right updates live "
                    . "as you change the amount and term — use it to pick a monthly payment you can comfortably afford. "
                    . "Once submitted, an admin will review and approve.",
                'variant' => 'warning',
            ],
            [
                'page' => 'loans.buyout',
                'title' => 'Move your bank loan to the staff fund',
                'body' => "If you already owe a bank, we can pay them off and you'll repay the staff fund instead — "
                    . "usually at a much lower rate. The interest you would have paid the bank stays inside the "
                    . "company pool, which means more cash for future staff loans. Upload your latest bank settlement "
                    . "quotation so admin can verify the payoff figure.",
                'variant' => 'success',
            ],
            [
                'page' => 'loans.my',
                'title' => 'Reading your schedule',
                'body' => "Click \"View schedule\" to see every installment. Payments are applied to the oldest due "
                    . "installment first — interest portion first, then principal.",
                'variant' => 'secondary',
            ],
            [
                'page' => 'loans.repay',
                'title' => 'Repayment tip',
                'body' => "You can pay any amount at any time. Paying more than the monthly installment shortens "
                    . "your loan and reduces total interest. Loans auto-close when fully paid.",
                'variant' => 'warning',
            ],
            [
                'page' => 'loans.admin.fund',
                'title' => 'Fund health at a glance',
                'body' => "Available balance is what you can still lend. If pending applications exceed available "
                    . "balance, encourage more contributions or stagger disbursements.",
                'variant' => 'primary',
            ],
            [
                'page' => 'loans.admin.applications',
                'title' => 'Approval workflow',
                'body' => "Pending applications need a decision (Approve or Reject) — no funds move at this step. "
                    . "After approval, click Disburse to actually deduct from the fund and generate the repayment "
                    . "schedule. Hand over cash out-of-band quoting the LN-XXXX reference.",
                'variant' => 'warning',
            ],
            [
                'page' => 'loans.admin.all',
                'title' => 'Search & filter',
                'body' => "Search by reference (LN-XXXX), member name, email, or employee number. "
                    . "Use the status filter to focus on active loans, pending approvals, or closed history.",
                'variant' => 'info',
            ],
        ];

        foreach ($tips as $tip) {
            HelpTip::updateOrCreate(['page' => $tip['page']], $tip);
        }
    }
}
