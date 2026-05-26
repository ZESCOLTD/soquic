<?php

namespace App\Livewire\Loans;

use App\Models\Fund;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Dashboard extends Component
{
    public function render(LoanService $service)
    {
        $user = Auth::user();
        $fund = Fund::primary();

        $contributionBalance = $service->memberContributionBalance($user->id);
        $maxLoan = bcmul($contributionBalance, (string) $fund->max_multiple_of_contribution, 2);

        $loans = Loan::where('user_id', $user->id)->latest()->get();
        $activeLoan = $loans->whereIn('status', ['active', 'disbursed'])->first();
        $nextDue = null;
        if ($activeLoan) {
            $nextDue = $activeLoan->repayments()
                ->whereIn('status', ['pending', 'partial', 'late'])
                ->orderBy('due_date')
                ->first();
        }

        $recentContributions = $user->contributions()->latest()->limit(5)->get();

        return view('livewire.loans.dashboard', [
            'fund' => $fund,
            'contributionBalance' => $contributionBalance,
            'maxLoan' => $maxLoan,
            'loans' => $loans,
            'activeLoan' => $activeLoan,
            'nextDue' => $nextDue,
            'recentContributions' => $recentContributions,
        ]);
    }
}
