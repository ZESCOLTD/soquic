<?php

namespace App\Livewire\Loans;

use App\Models\Fund;
use App\Services\LoanService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Apply extends Component
{
    public $principal = 0;
    public $termMonths = 12;
    public $purpose = '';

    public array $previewSchedule = [];
    public string $previewTotal = '0.00';
    public string $previewMonthly = '0.00';

    public function rules(): array
    {
        $fund = Fund::primary();
        return [
            'principal' => 'required|numeric|min:1',
            'termMonths' => "required|integer|min:1|max:{$fund->max_term_months}",
            'purpose' => 'nullable|string|max:500',
        ];
    }

    public function updated($name): void
    {
        if (in_array($name, ['principal', 'termMonths'], true)) {
            $this->buildPreview();
        }
    }

    public function buildPreview(): void
    {
        $fund = Fund::primary();
        if ($this->principal <= 0 || $this->termMonths < 1) {
            $this->previewSchedule = [];
            return;
        }
        $service = app(LoanService::class);
        $rows = $service->buildAmortizationSchedule(
            number_format($this->principal, 2, '.', ''),
            (float) $fund->default_interest_rate,
            (int) $this->termMonths,
            now()->addMonth()->startOfDay()
        );
        $this->previewSchedule = $rows;
        $this->previewMonthly = $rows[0]['total_due'] ?? '0.00';
        $this->previewTotal = array_reduce($rows, fn ($c, $r) => bcadd($c, $r['total_due'], 2), '0.00');
    }

    public function submit(LoanService $service)
    {
        $this->validate();
        try {
            $loan = $service->applyForLoan(Auth::user(), (float) $this->principal, (int) $this->termMonths, $this->purpose ?: null);
            session()->flash('success', "Application {$loan->reference} submitted for review.");
            return redirect()->route('loans.my');
        } catch (\Throwable $e) {
            $this->addError('principal', $e->getMessage());
        }
    }

    public function render()
    {
        $fund = Fund::primary();
        $contribBalance = app(LoanService::class)->memberContributionBalance(Auth::id());
        $maxLoan = bcmul($contribBalance, (string) $fund->max_multiple_of_contribution, 2);

        return view('livewire.loans.apply', [
            'fund' => $fund,
            'contribBalance' => $contribBalance,
            'maxLoan' => $maxLoan,
        ]);
    }
}
