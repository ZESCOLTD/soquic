<?php

namespace App\Livewire\Loans;

use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Repay extends Component
{
    public $loanId = null;
    public $amount = 0;
    public string $note = '';

    protected array $rules = [
        'loanId' => 'required|integer',
        'amount' => 'required|numeric|min:0.01',
        'note' => 'nullable|string|max:255',
    ];

    public function mount(?int $loan = null): void
    {
        $this->loanId = $loan;
    }

    public function submit(LoanService $service)
    {
        $this->validate();

        $loan = Loan::where('user_id', Auth::id())->findOrFail($this->loanId);
        try {
            $result = $service->recordRepayment($loan, (float) $this->amount, $this->note ?: null);
            session()->flash(
                'success',
                "Payment applied — principal {$result['applied_principal']}, interest {$result['applied_interest']}."
            );
            return redirect()->route('loans.my');
        } catch (\Throwable $e) {
            $this->addError('amount', $e->getMessage());
        }
    }

    public function render()
    {
        $loans = Loan::where('user_id', Auth::id())
            ->whereIn('status', ['active', 'disbursed'])
            ->get();

        return view('livewire.loans.repay', ['loans' => $loans]);
    }
}
