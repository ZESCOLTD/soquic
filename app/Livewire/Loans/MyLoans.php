<?php

namespace App\Livewire\Loans;

use App\Models\Loan;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class MyLoans extends Component
{
    public $expandedLoanId = null;

    public function toggle(int $id): void
    {
        $this->expandedLoanId = $this->expandedLoanId === $id ? null : $id;
    }

    public function render()
    {
        $loans = Loan::with('repayments')->where('user_id', Auth::id())->latest()->get();
        return view('livewire.loans.my-loans', ['loans' => $loans]);
    }
}
