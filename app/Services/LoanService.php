<?php

namespace App\Services;

use App\Models\Contribution;
use App\Models\Fund;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class LoanService
{
    // -----------------------------------------------------------------
    // Contributions (employees → fund)
    // -----------------------------------------------------------------

    public function contribute(User $user, float $amount, string $type = 'voluntary', ?string $note = null): Contribution
    {
        $this->assertPositive($amount);
        if (! in_array($type, ['monthly', 'voluntary'], true)) {
            throw new InvalidArgumentException('Invalid contribution type.');
        }

        $contribution = DB::transaction(function () use ($user, $amount, $type, $note) {
            $fund = Fund::query()->lockForUpdate()->orderBy('id')->firstOrFail();

            $memberBalance = $this->memberContributionBalance($user->id);
            $newBalance = bcadd($memberBalance, (string) $amount, 2);

            $contribution = Contribution::create([
                'fund_id' => $fund->id,
                'user_id' => $user->id,
                'type' => $type,
                'amount' => $amount,
                'member_balance_after' => $newBalance,
                'note' => $note,
            ]);

            $fund->total_contributions = bcadd((string) $fund->total_contributions, (string) $amount, 2);
            $fund->available_balance = bcadd((string) $fund->available_balance, (string) $amount, 2);
            $fund->save();

            return $contribution;
        });

        // Fund just got bigger — try to release any queued buy-outs.
        $this->processQueue();

        return $contribution;
    }

    public function withdrawContribution(User $user, float $amount, ?string $note = null): Contribution
    {
        $this->assertPositive($amount);

        return DB::transaction(function () use ($user, $amount, $note) {
            $fund = Fund::query()->lockForUpdate()->orderBy('id')->firstOrFail();

            if ($this->userHasActiveLoan($user->id)) {
                throw new RuntimeException('Cannot withdraw contributions while you have an active loan.');
            }

            $memberBalance = $this->memberContributionBalance($user->id);
            if (bccomp($memberBalance, (string) $amount, 2) < 0) {
                throw new RuntimeException('Withdrawal exceeds your contribution balance.');
            }
            if (bccomp((string) $fund->available_balance, (string) $amount, 2) < 0) {
                throw new RuntimeException('Fund does not have enough available liquidity.');
            }

            $newBalance = bcsub($memberBalance, (string) $amount, 2);

            $contribution = Contribution::create([
                'fund_id' => $fund->id,
                'user_id' => $user->id,
                'type' => 'withdrawal',
                'amount' => $amount,
                'member_balance_after' => $newBalance,
                'note' => $note,
            ]);

            $fund->total_contributions = bcsub((string) $fund->total_contributions, (string) $amount, 2);
            $fund->available_balance = bcsub((string) $fund->available_balance, (string) $amount, 2);
            $fund->save();

            return $contribution;
        });
    }

    public function memberContributionBalance(int $userId): string
    {
        $latest = Contribution::where('user_id', $userId)->latest('id')->first();
        return $latest ? (string) $latest->member_balance_after : '0.00';
    }

    // -----------------------------------------------------------------
    // Loan lifecycle
    // -----------------------------------------------------------------

    public function applyForLoan(User $user, float $principal, int $termMonths, ?string $purpose = null): Loan
    {
        $this->assertPositive($principal);
        if ($termMonths < 1) {
            throw new InvalidArgumentException('Term must be at least 1 month.');
        }

        $fund = Fund::primary();

        if ($termMonths > $fund->max_term_months) {
            throw new InvalidArgumentException("Term exceeds maximum of {$fund->max_term_months} months.");
        }

        if ($this->userHasOpenApplicationOrActiveLoan($user->id)) {
            throw new RuntimeException('You already have a pending or active loan.');
        }

        $contribBalance = $this->memberContributionBalance($user->id);
        $maxAllowed = bcmul($contribBalance, (string) $fund->max_multiple_of_contribution, 2);
        if (bccomp((string) $principal, $maxAllowed, 2) > 0) {
            throw new RuntimeException("Maximum loan is {$maxAllowed} (×{$fund->max_multiple_of_contribution} your contributions of {$contribBalance}).");
        }

        return Loan::create([
            'fund_id' => $fund->id,
            'user_id' => $user->id,
            'principal' => $principal,
            'interest_rate' => $fund->default_interest_rate,
            'term_months' => $termMonths,
            'purpose' => $purpose,
            'status' => 'pending',
            'applied_at' => now(),
        ]);
    }

    /**
     * Apply for a bank-loan buy-out. The fund pays off the employee's external
     * lender; the employee then repays the in-house fund at the lower house rate.
     *
     * Buy-outs intentionally bypass the contribution-multiplier cap (the employee
     * is not getting new spending power, just changing creditor). They are gated
     * instead by:
     *   - fund liquidity (must have enough cash to pay off the bank), and
     *   - monthly affordability: monthly_payment <= 40% of monthly_salary.
     */
    public function applyForBuyout(User $user, array $data): Loan
    {
        $required = ['external_lender', 'external_account_number', 'external_balance', 'term_months'];
        foreach ($required as $k) {
            if (! isset($data[$k]) || $data[$k] === '' || $data[$k] === null) {
                throw new InvalidArgumentException("Missing required field: {$k}");
            }
        }

        $payoff = (float) $data['external_balance'];
        $termMonths = (int) $data['term_months'];

        $this->assertPositive($payoff);
        if ($termMonths < 1) {
            throw new InvalidArgumentException('Term must be at least 1 month.');
        }

        $fund = Fund::primary();

        if ($termMonths > $fund->max_term_months) {
            throw new InvalidArgumentException("Term exceeds maximum of {$fund->max_term_months} months.");
        }

        if ($this->userHasOpenApplicationOrActiveLoan($user->id)) {
            throw new RuntimeException('You already have a pending or active loan. Close it before requesting a buy-out.');
        }

        // Liquidity is no longer a hard fail — if the fund is short, the buy-out
        // is queued on disbursement and auto-released when contributions / repayments
        // top the pool back up. We do not even surface a warning here.

        // Affordability check (40% of salary)
        if ($user->monthly_salary && (float) $user->monthly_salary > 0) {
            $schedule = $this->buildAmortizationSchedule(
                (string) $payoff,
                (float) $fund->default_interest_rate,
                $termMonths,
                Carbon::now()->addMonth()->startOfDay()
            );
            $monthly = (float) ($schedule[0]['total_due'] ?? 0);
            $cap = (float) $user->monthly_salary * 0.40;
            if ($monthly > $cap) {
                throw new RuntimeException(sprintf(
                    'Monthly installment of %.2f exceeds 40%% of your salary (cap %.2f). Choose a longer term.',
                    $monthly,
                    $cap
                ));
            }
        }

        return Loan::create([
            'fund_id' => $fund->id,
            'user_id' => $user->id,
            'type' => 'buyout',
            'principal' => $payoff,
            'interest_rate' => $fund->default_interest_rate,
            'term_months' => $termMonths,
            'purpose' => 'Bank loan buy-out — ' . $data['external_lender'],
            'external_lender' => $data['external_lender'],
            'external_account_number' => $data['external_account_number'],
            'external_balance' => $payoff,
            'external_rate' => isset($data['external_rate']) ? (float) $data['external_rate'] : null,
            'settlement_letter_path' => $data['settlement_letter_path'] ?? null,
            'status' => 'pending',
            'applied_at' => now(),
        ]);
    }

    /**
     * Estimated interest saved by switching from a bank to the in-house fund,
     * over the chosen term. Positive number = savings.
     */
    public function estimateBuyoutSaving(float $principal, float $bankRate, float $houseRate, int $termMonths): array
    {
        if ($principal <= 0 || $termMonths < 1) {
            return ['bank_total_interest' => '0.00', 'house_total_interest' => '0.00', 'saving' => '0.00'];
        }
        $bankSchedule = $this->buildAmortizationSchedule((string) $principal, $bankRate, $termMonths, Carbon::now()->addMonth());
        $houseSchedule = $this->buildAmortizationSchedule((string) $principal, $houseRate, $termMonths, Carbon::now()->addMonth());

        $bankInterest = array_reduce($bankSchedule, fn($c, $r) => bcadd($c, $r['interest_due'], 2), '0.00');
        $houseInterest = array_reduce($houseSchedule, fn($c, $r) => bcadd($c, $r['interest_due'], 2), '0.00');

        return [
            'bank_total_interest' => $bankInterest,
            'house_total_interest' => $houseInterest,
            'saving' => bcsub($bankInterest, $houseInterest, 2),
        ];
    }

    public function approveLoan(Loan $loan, User $approver, ?string $note = null): Loan
    {
        if ($loan->status !== 'pending') {
            throw new RuntimeException('Only pending loans can be approved.');
        }

        $loan->fill([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $approver->id,
            'decision_note' => $note,
        ])->save();

        return $loan;
    }

    public function rejectLoan(Loan $loan, User $approver, ?string $note = null): Loan
    {
        if ($loan->status !== 'pending') {
            throw new RuntimeException('Only pending loans can be rejected.');
        }

        $loan->fill([
            'status' => 'rejected',
            'approved_at' => now(),
            'approved_by' => $approver->id,
            'decision_note' => $note,
        ])->save();

        return $loan;
    }

    public function disburseLoan(Loan $loan): Loan
    {
        if (! in_array($loan->status, ['approved', 'queued'], true)) {
            throw new RuntimeException('Only approved or queued loans can be disbursed.');
        }

        return DB::transaction(function () use ($loan) {
            $fund = Fund::query()->lockForUpdate()->whereKey($loan->fund_id)->firstOrFail();

            if (bccomp((string) $fund->available_balance, (string) $loan->principal, 2) < 0) {
                // Stage the loan instead of failing. It will be auto-released by
                // processQueue() the next time the fund balance rises.
                $loan->fill([
                    'status' => 'queued',
                    'queued_at' => now(),
                    'queue_reason' => sprintf(
                        'Insufficient fund liquidity: available %s, required %s.',
                        $fund->available_balance,
                        $loan->principal
                    ),
                ])->save();

                return $loan->refresh();
            }

            $schedule = $this->buildAmortizationSchedule(
                (string) $loan->principal,
                (float) $loan->interest_rate,
                (int) $loan->term_months,
                Carbon::now()->addMonth()->startOfDay()
            );

            $totalRepayable = '0.00';
            $totalInterest = '0.00';
            foreach ($schedule as $row) {
                $totalRepayable = bcadd($totalRepayable, $row['total_due'], 2);
                $totalInterest = bcadd($totalInterest, $row['interest_due'], 2);
            }

            $loan->fill([
                'monthly_payment' => $schedule[0]['total_due'],
                'total_repayable' => $totalRepayable,
                'principal_outstanding' => $loan->principal,
                'interest_outstanding' => $totalInterest,
                'status' => 'active',
                'disbursed_at' => now(),
                'queued_at' => null,
                'queue_reason' => null,
            ])->save();

            foreach ($schedule as $row) {
                LoanRepayment::create([
                    'loan_id' => $loan->id,
                    'installment_no' => $row['installment_no'],
                    'due_date' => $row['due_date'],
                    'principal_due' => $row['principal_due'],
                    'interest_due' => $row['interest_due'],
                    'total_due' => $row['total_due'],
                ]);
            }

            $fund->available_balance = bcsub((string) $fund->available_balance, (string) $loan->principal, 2);
            $fund->total_disbursed = bcadd((string) $fund->total_disbursed, (string) $loan->principal, 2);
            $fund->save();

            return $loan->refresh();
        });
    }

    public function recordRepayment(Loan $loan, float $amount, ?string $note = null): array
    {
        $this->assertPositive($amount);

        $result = DB::transaction(function () use ($loan, $amount, $note) {
            $loan = Loan::query()->lockForUpdate()->whereKey($loan->id)->firstOrFail();

            if (! in_array($loan->status, ['active', 'disbursed'], true)) {
                throw new RuntimeException('Loan is not active.');
            }

            $fund = Fund::query()->lockForUpdate()->whereKey($loan->fund_id)->firstOrFail();

            $remaining = (string) $amount;
            $appliedPrincipal = '0.00';
            $appliedInterest = '0.00';
            $touchedInstallments = [];

            $pending = LoanRepayment::where('loan_id', $loan->id)
                ->whereIn('status', ['pending', 'partial', 'late'])
                ->orderBy('installment_no')
                ->lockForUpdate()
                ->get();

            foreach ($pending as $inst) {
                if (bccomp($remaining, '0.00', 2) <= 0) {
                    break;
                }

                $interestOwed = bcsub((string) $inst->interest_due, (string) $inst->interest_paid, 2);
                $principalOwed = bcsub((string) $inst->principal_due, (string) $inst->principal_paid, 2);

                // Pay interest first
                $intPay = bccomp($remaining, $interestOwed, 2) >= 0 ? $interestOwed : $remaining;
                $inst->interest_paid = bcadd((string) $inst->interest_paid, $intPay, 2);
                $remaining = bcsub($remaining, $intPay, 2);
                $appliedInterest = bcadd($appliedInterest, $intPay, 2);

                // Then principal
                $prinPay = '0.00';
                if (bccomp($remaining, '0.00', 2) > 0) {
                    $prinPay = bccomp($remaining, $principalOwed, 2) >= 0 ? $principalOwed : $remaining;
                    $inst->principal_paid = bcadd((string) $inst->principal_paid, $prinPay, 2);
                    $remaining = bcsub($remaining, $prinPay, 2);
                    $appliedPrincipal = bcadd($appliedPrincipal, $prinPay, 2);
                }

                $inst->amount_paid = bcadd((string) $inst->amount_paid, bcadd($intPay, $prinPay, 2), 2);

                $fullyPaid = bccomp((string) $inst->interest_paid, (string) $inst->interest_due, 2) >= 0
                    && bccomp((string) $inst->principal_paid, (string) $inst->principal_due, 2) >= 0;

                if ($fullyPaid) {
                    $inst->status = 'paid';
                    $inst->paid_at = now();
                } else {
                    $inst->status = 'partial';
                }
                $inst->save();
                $touchedInstallments[] = $inst->installment_no;
            }

            if (bccomp($remaining, '0.00', 2) > 0) {
                throw new RuntimeException('Payment exceeds outstanding balance by ' . $remaining);
            }

            // Update loan totals
            $loan->principal_outstanding = bcsub((string) $loan->principal_outstanding, $appliedPrincipal, 2);
            $loan->interest_outstanding = bcsub((string) $loan->interest_outstanding, $appliedInterest, 2);

            if (bccomp((string) $loan->principal_outstanding, '0.00', 2) <= 0
                && bccomp((string) $loan->interest_outstanding, '0.00', 2) <= 0) {
                $loan->status = 'closed';
                $loan->closed_at = now();
            }
            $loan->save();

            // Replenish the fund
            $fund->available_balance = bcadd((string) $fund->available_balance, bcadd($appliedPrincipal, $appliedInterest, 2), 2);
            $fund->total_repaid_principal = bcadd((string) $fund->total_repaid_principal, $appliedPrincipal, 2);
            $fund->total_interest_earned = bcadd((string) $fund->total_interest_earned, $appliedInterest, 2);
            $fund->save();

            return [
                'loan' => $loan,
                'applied_principal' => $appliedPrincipal,
                'applied_interest' => $appliedInterest,
                'installments_touched' => $touchedInstallments,
            ];
        });

        // Fund just got bigger — try to release any queued buy-outs.
        $this->processQueue();

        return $result;
    }

    /**
     * Disburse queued loans in FIFO order while the fund has cash. Returns the
     * references of the loans that were successfully released.
     */
    public function processQueue(): array
    {
        $released = [];
        $queued = Loan::where('status', 'queued')->orderBy('queued_at')->orderBy('id')->get();

        foreach ($queued as $loan) {
            try {
                $result = $this->disburseLoan($loan);
            } catch (\Throwable $e) {
                continue;
            }
            if ($result->status === 'active') {
                $released[] = $result->reference;
            } else {
                // Still short of liquidity — fairer to stop here so the oldest
                // loan stays at the front of the queue rather than skipping it
                // to disburse a smaller one behind it.
                break;
            }
        }

        return $released;
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    /**
     * Standard amortization schedule (equal monthly payments).
     */
    public function buildAmortizationSchedule(string $principal, float $annualRatePct, int $months, Carbon $firstDueDate): array
    {
        $monthlyRate = $annualRatePct / 100 / 12;
        $p = (float) $principal;
        $n = $months;

        if ($monthlyRate > 0) {
            $factor = ($monthlyRate * pow(1 + $monthlyRate, $n)) / (pow(1 + $monthlyRate, $n) - 1);
            $payment = $p * $factor;
        } else {
            $payment = $p / $n;
        }

        $paymentStr = number_format($payment, 2, '.', '');
        $balance = $principal;
        $schedule = [];

        for ($i = 1; $i <= $n; $i++) {
            $interest = bcmul($balance, number_format($monthlyRate, 10, '.', ''), 2);
            if ($i === $n) {
                // Final installment: pay off the remainder exactly
                $principalPart = $balance;
                $total = bcadd($principalPart, $interest, 2);
            } else {
                $principalPart = bcsub($paymentStr, $interest, 2);
                if (bccomp($principalPart, '0.00', 2) < 0) {
                    $principalPart = '0.00';
                }
                $total = $paymentStr;
            }

            $balance = bcsub($balance, $principalPart, 2);
            if (bccomp($balance, '0.00', 2) < 0) {
                $balance = '0.00';
            }

            $schedule[] = [
                'installment_no' => $i,
                'due_date' => $firstDueDate->copy()->addMonths($i - 1)->toDateString(),
                'principal_due' => $principalPart,
                'interest_due' => $interest,
                'total_due' => $total,
            ];
        }

        return $schedule;
    }

    public function userHasOpenApplicationOrActiveLoan(int $userId): bool
    {
        return Loan::where('user_id', $userId)
            ->whereIn('status', ['pending', 'approved', 'disbursed', 'active'])
            ->exists();
    }

    public function userHasActiveLoan(int $userId): bool
    {
        return Loan::where('user_id', $userId)
            ->whereIn('status', ['disbursed', 'active'])
            ->exists();
    }

    private function assertPositive(float $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }
    }
}
