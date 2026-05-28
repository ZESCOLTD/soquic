<?php

namespace App\Livewire\Loans\Admin;

use App\Models\Contribution;
use App\Models\Fund;
use App\Models\Loan;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class FundOverview extends Component
{
    public function render()
    {
        $fund = Fund::primary();
        $stats = [
            'members' => User::count(),
            'contributors' => Contribution::query()->distinct('user_id')->count('user_id'),
            'active_loans' => Loan::whereIn('status', ['active', 'disbursed'])->count(),
            'pending_loans' => Loan::where('status', 'pending')->count(),
            'approved_loans' => Loan::where('status', 'approved')->count(),
            'queued_loans' => Loan::where('status', 'queued')->count(),
            'closed_loans' => Loan::where('status', 'closed')->count(),
        ];

        $recentContributions = Contribution::with('user')->latest()->limit(8)->get();
        $recentLoans = Loan::with('user')->latest()->limit(8)->get();

        return view('livewire.loans.admin.fund-overview', [
            'fund' => $fund,
            'stats' => $stats,
            'recentContributions' => $recentContributions,
            'recentLoans' => $recentLoans,
        ]);
    }
}
