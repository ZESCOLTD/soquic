<?php

namespace App\Livewire\Loans\Admin;

use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Applications extends Component
{
    public array $notes = [];

    public function approve(int $loanId, LoanService $service): void
    {
        $loan = Loan::findOrFail($loanId);
        try {
            $service->approveLoan($loan, Auth::user(), $this->notes[$loanId] ?? null);
            session()->flash('success', "Loan {$loan->reference} approved.");
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function reject(int $loanId, LoanService $service): void
    {
        $loan = Loan::findOrFail($loanId);
        try {
            $service->rejectLoan($loan, Auth::user(), $this->notes[$loanId] ?? null);
            session()->flash('success', "Loan {$loan->reference} rejected.");
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function disburse(int $loanId, LoanService $service): void
    {
        $loan = Loan::findOrFail($loanId);
        try {
            $service->disburseLoan($loan);
            session()->flash('success', "Loan {$loan->reference} disbursed.");
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $pending = Loan::with('user')->where('status', 'pending')->latest()->get();
        $approved = Loan::with('user')->where('status', 'approved')->latest()->get();

        return view('livewire.loans.admin.applications', [
            'pending' => $pending,
            'approved' => $approved,
        ]);
    }
}
