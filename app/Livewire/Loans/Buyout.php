<?php

namespace App\Livewire\Loans;

use App\Models\Fund;
use App\Services\LoanService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class Buyout extends Component
{
    use WithFileUploads;

    public string $externalLender = '';
    public string $externalAccountNumber = '';
    public $externalBalance = 0;
    public $externalRate = 25;          // bank rate, %
    public $termMonths = 24;
    public $settlementLetter = null;    // uploaded file

    public array $saving = ['bank_total_interest' => '0.00', 'house_total_interest' => '0.00', 'saving' => '0.00'];
    public string $previewMonthly = '0.00';

    public function rules(): array
    {
        $fund = Fund::primary();
        return [
            'externalLender'        => 'required|string|max:120',
            'externalAccountNumber' => 'required|string|max:60',
            'externalBalance'       => 'required|numeric|min:1',
            'externalRate'          => 'required|numeric|min:0|max:100',
            'termMonths'            => "required|integer|min:1|max:{$fund->max_term_months}",
            'settlementLetter'      => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ];
    }

    public function updated($name): void
    {
        if (in_array($name, ['externalBalance', 'externalRate', 'termMonths'], true)) {
            $this->recalc();
        }
    }

    public function recalc(): void
    {
        $fund = Fund::primary();
        $service = app(LoanService::class);

        $this->saving = $service->estimateBuyoutSaving(
            (float) $this->externalBalance,
            (float) $this->externalRate,
            (float) $fund->default_interest_rate,
            (int) $this->termMonths
        );

        if ($this->externalBalance > 0 && $this->termMonths > 0) {
            $schedule = $service->buildAmortizationSchedule(
                (string) $this->externalBalance,
                (float) $fund->default_interest_rate,
                (int) $this->termMonths,
                now()->addMonth()->startOfDay()
            );
            $this->previewMonthly = $schedule[0]['total_due'] ?? '0.00';
        } else {
            $this->previewMonthly = '0.00';
        }
    }

    public function submit(LoanService $service)
    {
        $this->validate();

        $path = null;
        if ($this->settlementLetter) {
            $path = $this->settlementLetter->store('settlement-letters', 'local');
        }

        try {
            $loan = $service->applyForBuyout(Auth::user(), [
                'external_lender'         => $this->externalLender,
                'external_account_number' => $this->externalAccountNumber,
                'external_balance'        => (float) $this->externalBalance,
                'external_rate'           => (float) $this->externalRate,
                'term_months'             => (int) $this->termMonths,
                'settlement_letter_path'  => $path,
            ]);
            session()->flash('success', "Buy-out request {$loan->reference} submitted. Admin will verify the payoff figure and disburse to {$this->externalLender}.");
            return redirect()->route('loans.my');
        } catch (\Throwable $e) {
            $this->addError('externalBalance', $e->getMessage());
        }
    }

    public function render()
    {
        $fund = Fund::primary();
        return view('livewire.loans.buyout', [
            'fund' => $fund,
        ]);
    }
}
