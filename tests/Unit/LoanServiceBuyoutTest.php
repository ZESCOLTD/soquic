<?php

namespace Tests\Unit;

use App\Models\Fund;
use App\Models\User;
use App\Services\LoanService;
use Database\Seeders\FundSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class LoanServiceBuyoutTest extends TestCase
{
    use RefreshDatabase;

    protected LoanService $service;
    protected User $user;
    protected Fund $fund;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FundSeeder::class);

        $this->service = app(LoanService::class);
        $this->user = User::create([
            'name'           => 'Buyout Tester',
            'email'          => 'buyout@example.com',
            'password'       => Hash::make('password'),
            'employee_no'    => 'EMP-9999',
            'monthly_salary' => 5000,
        ]);

        $this->fund = Fund::primary();
        // Top up liquidity so buy-outs can pass the available_balance gate.
        $this->fund->available_balance = '20000.00';
        $this->fund->total_contributions = '20000.00';
        $this->fund->save();
    }

    /** @test */
    public function estimate_saving_returns_positive_when_bank_rate_exceeds_house_rate(): void
    {
        $result = $this->service->estimateBuyoutSaving(10000, 25.0, 10.0, 24);

        $this->assertArrayHasKey('bank_total_interest', $result);
        $this->assertArrayHasKey('house_total_interest', $result);
        $this->assertArrayHasKey('saving', $result);

        $this->assertGreaterThan((float) $result['house_total_interest'], (float) $result['bank_total_interest']);
        $this->assertGreaterThan(0, (float) $result['saving']);
    }

    /** @test */
    public function estimate_saving_is_zero_when_rates_match(): void
    {
        $result = $this->service->estimateBuyoutSaving(10000, 10.0, 10.0, 24);
        $this->assertEquals(0.0, (float) $result['saving']);
    }

    /** @test */
    public function estimate_saving_handles_invalid_input_gracefully(): void
    {
        $this->assertEquals('0.00', $this->service->estimateBuyoutSaving(0, 25, 10, 24)['saving']);
        $this->assertEquals('0.00', $this->service->estimateBuyoutSaving(1000, 25, 10, 0)['saving']);
    }

    /** @test */
    public function apply_for_buyout_creates_pending_loan_with_external_fields(): void
    {
        $loan = $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Test Bank',
            'external_account_number' => '0100000000',
            'external_balance'        => 5000,
            'external_rate'           => 22.5,
            'term_months'             => 24,
        ]);

        $this->assertEquals('buyout', $loan->type);
        $this->assertEquals('pending', $loan->status);
        $this->assertEquals('Test Bank', $loan->external_lender);
        $this->assertEquals('0100000000', $loan->external_account_number);
        $this->assertEquals('5000.00', (string) $loan->external_balance);
        $this->assertEquals('22.50', (string) $loan->external_rate);
        $this->assertEquals('5000.00', (string) $loan->principal);
        $this->assertEquals($this->user->id, $loan->user_id);
        $this->assertTrue($loan->isBuyout());
    }

    /** @test */
    public function apply_for_buyout_bypasses_contribution_multiplier_cap(): void
    {
        // User has zero contributions — a standard loan would be blocked.
        $loan = $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Test Bank',
            'external_account_number' => '0100000000',
            'external_balance'        => 4000,
            'term_months'             => 24,
        ]);

        $this->assertNotNull($loan);
        $this->assertEquals('buyout', $loan->type);
    }

    /** @test */
    public function apply_for_buyout_rejects_missing_required_fields(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->applyForBuyout($this->user, [
            'external_balance' => 1000,
            'term_months'      => 12,
            // missing lender + account
        ]);
    }

    /** @test */
    public function apply_for_buyout_rejects_when_user_has_open_loan(): void
    {
        // First buyout — fine.
        $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Bank A',
            'external_account_number' => '111',
            'external_balance'        => 1000,
            'term_months'             => 12,
        ]);

        // Second — must fail.
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('pending or active loan');

        $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Bank B',
            'external_account_number' => '222',
            'external_balance'        => 1000,
            'term_months'             => 12,
        ]);
    }

    /** @test */
    public function apply_for_buyout_succeeds_even_when_payoff_exceeds_fund_liquidity(): void
    {
        // Liquidity is no longer a hard fail at apply-time — the loan is queued
        // on disbursement instead. Application itself must always succeed.
        $loan = $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 25000, // above fund's 20000 available_balance
            'term_months'             => 24,
        ]);

        $this->assertEquals('pending', $loan->status);
        $this->assertEquals('buyout', $loan->type);
    }

    /** @test */
    public function apply_for_buyout_enforces_40_percent_salary_affordability_cap(): void
    {
        // monthly_salary=5000 → cap=2000. Force a too-short term so monthly > 2000.
        // principal=10000, term=3 months @ 10% APR → monthly ≈ 3389
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds 40');

        $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 10000,
            'term_months'             => 3,
        ]);
    }

    /** @test */
    public function apply_for_buyout_rejects_term_above_fund_max(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('exceeds maximum');

        $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 1000,
            'term_months'             => $this->fund->max_term_months + 1,
        ]);
    }

    // -----------------------------------------------------------------
    // Liquidity-queue staging
    // -----------------------------------------------------------------

    /** @test */
    public function disburse_queues_loan_when_fund_is_short(): void
    {
        // Drain the fund so disbursement cannot complete.
        $this->fund->available_balance = '100.00';
        $this->fund->save();

        $loan = $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 5000,
            'term_months'             => 24,
        ]);
        $this->service->approveLoan($loan, $this->user);

        $result = $this->service->disburseLoan($loan->fresh());

        $this->assertEquals('queued', $result->status);
        $this->assertNotNull($result->queued_at);
        $this->assertStringContainsString('Insufficient fund liquidity', $result->queue_reason);
        // Fund balance must NOT have been touched.
        $this->assertEquals('100.00', (string) $this->fund->fresh()->available_balance);
    }

    /** @test */
    public function process_queue_releases_queued_loan_once_fund_has_cash(): void
    {
        $this->fund->available_balance = '100.00';
        $this->fund->save();

        $loan = $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 3000,
            'term_months'             => 24,
        ]);
        $this->service->approveLoan($loan, $this->user);
        $this->service->disburseLoan($loan->fresh());
        $this->assertEquals('queued', $loan->fresh()->status);

        // Top up via another member's contribution.
        $other = User::create([
            'name'        => 'Topper',
            'email'       => 'top@example.com',
            'password'    => Hash::make('password'),
            'employee_no' => 'EMP-TOP',
        ]);
        $this->service->contribute($other, 5000, 'voluntary');

        $released = $loan->fresh();
        $this->assertEquals('active', $released->status);
        $this->assertNotNull($released->disbursed_at);
        $this->assertNull($released->queued_at);
        $this->assertNull($released->queue_reason);
    }

    /** @test */
    public function process_queue_keeps_loan_queued_when_fund_still_short(): void
    {
        $this->fund->available_balance = '100.00';
        $this->fund->save();

        $loan = $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 9000,
            'term_months'             => 24,
        ]);
        $this->service->approveLoan($loan, $this->user);
        $this->service->disburseLoan($loan->fresh());

        // Small contribution that still doesn't cover the queued loan.
        $other = User::create([
            'name'        => 'Small Topper',
            'email'       => 'small@example.com',
            'password'    => Hash::make('password'),
            'employee_no' => 'EMP-SML',
        ]);
        $this->service->contribute($other, 200, 'voluntary');

        $this->assertEquals('queued', $loan->fresh()->status);
        $released = $this->service->processQueue();
        $this->assertEmpty($released);
    }

    /** @test */
    public function process_queue_releases_in_fifo_order_and_stops_when_fund_exhausted(): void
    {
        // Make sure fund starts empty.
        $this->fund->available_balance = '0.00';
        $this->fund->save();

        // Three users, three queued buy-outs.
        $users = [];
        $loans = [];
        foreach (['A', 'B', 'C'] as $i => $tag) {
            $u = User::create([
                'name'           => "User {$tag}",
                'email'          => "user{$tag}@example.com",
                'password'       => Hash::make('password'),
                'employee_no'    => "EMP-{$tag}",
                'monthly_salary' => 8000,
            ]);
            $users[] = $u;
            $loan = $this->service->applyForBuyout($u, [
                'external_lender'         => 'Bank',
                'external_account_number' => '1' . $i,
                'external_balance'        => 4000,
                'term_months'             => 24,
            ]);
            $this->service->approveLoan($loan, $u);
            $this->service->disburseLoan($loan->fresh());
            $loans[] = $loan->fresh();
            // Ensure deterministic ordering of queued_at
            $loans[$i]->queued_at = now()->subMinutes(10 - $i);
            $loans[$i]->save();
        }

        // Inject just enough for the first two (4000 * 2 = 8000).
        $this->fund->available_balance = '8000.00';
        $this->fund->save();

        $released = $this->service->processQueue();

        $this->assertCount(2, $released);
        $this->assertEquals('active', $loans[0]->fresh()->status);
        $this->assertEquals('active', $loans[1]->fresh()->status);
        $this->assertEquals('queued', $loans[2]->fresh()->status);
    }

    /** @test */
    public function repayment_replenishes_fund_and_releases_queued_loan(): void
    {
        // Setup: a borrower with an active standard loan to repay, and a buy-out queued.
        $this->fund->available_balance = '5000.00';
        $this->fund->save();

        $borrower = User::create([
            'name'           => 'Borrower',
            'email'          => 'borrower@example.com',
            'password'       => Hash::make('password'),
            'employee_no'    => 'EMP-BOR',
            'monthly_salary' => 10000,
        ]);
        // Contribute enough to satisfy the multiplier cap.
        $this->service->contribute($borrower, 2000, 'voluntary');

        $stdLoan = $this->service->applyForLoan($borrower, 2000, 12, 'std');
        $this->service->approveLoan($stdLoan, $borrower);
        $this->service->disburseLoan($stdLoan->fresh());

        // Now queue a buy-out (fund near-empty after that disbursement).
        $this->fund->refresh();
        // Drain to make sure the buy-out queues.
        $this->fund->available_balance = '0.00';
        $this->fund->save();

        $buyout = $this->service->applyForBuyout($this->user, [
            'external_lender'         => 'Bank',
            'external_account_number' => '999',
            'external_balance'        => 1500,
            'term_months'             => 24,
        ]);
        $this->service->approveLoan($buyout, $this->user);
        $this->service->disburseLoan($buyout->fresh());
        $this->assertEquals('queued', $buyout->fresh()->status);

        // Borrower makes a repayment — fund replenishes — queue releases.
        $this->service->recordRepayment($stdLoan->fresh(), 1800);

        $this->assertEquals('active', $buyout->fresh()->status);
    }
}
