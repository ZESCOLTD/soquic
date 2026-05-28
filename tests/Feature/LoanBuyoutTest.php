<?php

namespace Tests\Feature;

use App\Models\Fund;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Database\Seeders\FundSeeder;
use Database\Seeders\HelpTipSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LoanBuyoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $employee;
    protected Fund $fund;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, FundSeeder::class, HelpTipSeeder::class]);

        $this->admin = User::where('email', 'admin@example.com')->first();
        $this->employee = User::find(1);
        $this->employee->update(['monthly_salary' => 5000]);

        // Top up fund liquidity so buy-out disbursements can succeed.
        $this->fund = Fund::primary();
        $this->fund->available_balance = '50000.00';
        $this->fund->total_contributions = '50000.00';
        $this->fund->save();
    }

    /** @test */
    public function buyout_page_renders_for_authenticated_employee(): void
    {
        $this->actingAs($this->employee)
             ->get(route('loans.buyout'))
             ->assertSuccessful()
             ->assertSeeText('Consolidate a Bank Loan');
    }

    /** @test */
    public function buyout_page_requires_authentication(): void
    {
        $this->get(route('loans.buyout'))->assertRedirect(route('login'));
    }

    /** @test */
    public function buyout_livewire_form_creates_pending_buyout_loan(): void
    {
        Livewire::actingAs($this->employee)
            ->test(\App\Livewire\Loans\Buyout::class)
            ->set('externalLender', 'Standard Chartered')
            ->set('externalAccountNumber', '0100123456')
            ->set('externalBalance', 8000)
            ->set('externalRate', 22)
            ->set('termMonths', 24)
            ->call('submit')
            ->assertRedirect(route('loans.my'));

        $loan = Loan::where('user_id', $this->employee->id)->where('type', 'buyout')->first();
        $this->assertNotNull($loan);
        $this->assertEquals('pending', $loan->status);
        $this->assertEquals('Standard Chartered', $loan->external_lender);
        $this->assertEquals('8000.00', (string) $loan->external_balance);
    }

    /** @test */
    public function buyout_livewire_form_validates_required_fields(): void
    {
        Livewire::actingAs($this->employee)
            ->test(\App\Livewire\Loans\Buyout::class)
            ->set('externalLender', '')
            ->set('externalAccountNumber', '')
            ->set('externalBalance', 0)
            ->set('termMonths', 24)
            ->call('submit')
            ->assertHasErrors(['externalLender', 'externalAccountNumber', 'externalBalance']);
    }

    /** @test */
    public function buyout_livewire_savings_recalculates_on_input_change(): void
    {
        $component = Livewire::actingAs($this->employee)
            ->test(\App\Livewire\Loans\Buyout::class)
            ->set('externalBalance', 10000)
            ->set('externalRate', 25)
            ->set('termMonths', 24);

        $saving = $component->get('saving');
        $this->assertGreaterThan(0, (float) $saving['saving']);
        $this->assertGreaterThan(0, (float) $component->get('previewMonthly'));
    }

    /** @test */
    public function api_buyout_creates_loan_and_returns_201(): void
    {
        $this->actingAs($this->employee, 'sanctum')
             ->postJson('/api/loans/buyout', [
                 'external_lender'         => 'API Bank',
                 'external_account_number' => '0200000000',
                 'external_balance'        => 6000,
                 'external_rate'           => 20,
                 'term_months'             => 24,
             ])
             ->assertCreated()
             ->assertJsonPath('data.type', 'buyout')
             ->assertJsonPath('data.external_lender', 'API Bank');

        $this->assertDatabaseHas('loans', [
            'user_id'         => $this->employee->id,
            'type'            => 'buyout',
            'external_lender' => 'API Bank',
            'status'          => 'pending',
        ]);
    }

    /** @test */
    public function api_buyout_validates_input(): void
    {
        $this->actingAs($this->employee, 'sanctum')
             ->postJson('/api/loans/buyout', [
                 'external_balance' => -1,
                 'term_months'      => 0,
             ])
             ->assertStatus(422);
    }

    /** @test */
    public function api_buyout_requires_authentication(): void
    {
        $this->postJson('/api/loans/buyout', [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 1000,
            'term_months'             => 12,
        ])->assertUnauthorized();
    }

    /** @test */
    public function admin_can_approve_and_disburse_a_buyout_loan_and_fund_balance_drops(): void
    {
        $loan = app(LoanService::class)->applyForBuyout($this->employee, [
            'external_lender'         => 'Old Bank',
            'external_account_number' => '0100000000',
            'external_balance'        => 5000,
            'external_rate'           => 22,
            'term_months'             => 24,
        ]);

        $balanceBefore = (float) Fund::primary()->available_balance;

        $this->actingAs($this->admin, 'sanctum')
             ->postJson("/api/admin/loans/{$loan->id}/approve", ['note' => 'Verified payoff'])
             ->assertOk();
        $this->actingAs($this->admin, 'sanctum')
             ->postJson("/api/admin/loans/{$loan->id}/disburse")
             ->assertOk();

        $loan->refresh();
        $this->assertEquals('active', $loan->status);
        $this->assertGreaterThan(0, (float) $loan->monthly_payment);
        $this->assertCount($loan->term_months, $loan->repayments);

        $balanceAfter = (float) Fund::primary()->available_balance;
        $this->assertEquals($balanceBefore - 5000, $balanceAfter);
    }

    /** @test */
    public function employee_can_repay_a_buyout_loan(): void
    {
        $loan = app(LoanService::class)->applyForBuyout($this->employee, [
            'external_lender'         => 'Old Bank',
            'external_account_number' => '0100000000',
            'external_balance'        => 3000,
            'term_months'             => 12,
        ]);
        app(LoanService::class)->approveLoan($loan, $this->admin);
        app(LoanService::class)->disburseLoan($loan);

        $outstandingBefore = (float) $loan->principal_outstanding + (float) $loan->interest_outstanding;

        $this->actingAs($this->employee, 'sanctum')
             ->postJson("/api/loans/{$loan->id}/repayments", ['amount' => 100])
             ->assertCreated();

        $loan->refresh();
        $outstandingAfter = (float) $loan->principal_outstanding + (float) $loan->interest_outstanding;
        $this->assertEqualsWithDelta($outstandingBefore - 100, $outstandingAfter, 0.01);
    }

    /** @test */
    public function settlement_letter_route_returns_404_when_file_missing(): void
    {
        $loan = app(LoanService::class)->applyForBuyout($this->employee, [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 1000,
            'term_months'             => 12,
        ]);

        $this->actingAs($this->admin)
             ->get(route('loans.admin.settlement-letter', $loan))
             ->assertNotFound();
    }

    /** @test */
    public function settlement_letter_route_downloads_when_file_present(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('settlement.pdf', 5, 'application/pdf');
        $path = $file->store('settlement-letters', 'local');

        $loan = app(LoanService::class)->applyForBuyout($this->employee, [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 1000,
            'term_months'             => 12,
        ]);
        $loan->update(['settlement_letter_path' => $path]);

        $this->actingAs($this->admin)
             ->get(route('loans.admin.settlement-letter', $loan))
             ->assertOk();
    }

    /** @test */
    public function non_admin_cannot_download_settlement_letter(): void
    {
        $loan = app(LoanService::class)->applyForBuyout($this->employee, [
            'external_lender'         => 'Bank',
            'external_account_number' => '111',
            'external_balance'        => 1000,
            'term_months'             => 12,
        ]);

        $this->actingAs($this->employee)
             ->get(route('loans.admin.settlement-letter', $loan))
             ->assertForbidden();
    }
}
