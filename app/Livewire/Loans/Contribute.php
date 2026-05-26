<?php

namespace App\Livewire\Loans;

use App\Services\LoanService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Contribute extends Component
{
    public $type = 'monthly';
    public $amount = 0;
    public $note = '';

    protected array $rules = [
        'type' => 'required|in:monthly,voluntary',
        'amount' => 'required|numeric|min:0.01',
        'note' => 'nullable|string|max:255',
    ];

    public function submit(LoanService $service)
    {
        $this->validate();
        try {
            $c = $service->contribute(Auth::user(), (float) $this->amount, $this->type, $this->note ?: null);
            session()->flash('success', "Contribution recorded — ref {$c->reference}. New balance: {$c->member_balance_after}.");
            return redirect()->route('loans.dashboard');
        } catch (\Throwable $e) {
            $this->addError('amount', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.loans.contribute');
    }
}
