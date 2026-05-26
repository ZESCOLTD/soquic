<?php

namespace App\Livewire\Loans\Admin;

use App\Models\Loan;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class AllLoans extends Component
{
    use WithPagination;

    public string $statusFilter = '';
    public string $search = '';

    protected $queryString = ['statusFilter', 'search'];

    public function updating($name): void
    {
        if (in_array($name, ['statusFilter', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $query = Loan::with('user')->latest();

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->search !== '') {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                                                    ->orWhere('email', 'like', "%{$search}%")
                                                    ->orWhere('employee_no', 'like', "%{$search}%"));
            });
        }

        $loans = $query->paginate(20);

        return view('livewire.loans.admin.all-loans', ['loans' => $loans]);
    }
}
