<div>
    <x-page-header title="Make a Contribution" subtitle="Grow your savings and unlock more borrowing power." icon="bi-piggy-bank-fill" />

    <div class="row g-4">
        <div class="col-lg-7">
            <x-help-tip page="loans.contribute" />

            <div class="card">
                <div class="card-header"><i class="bi bi-cash-stack text-success me-2"></i> Contribution details</div>
                <div class="card-body">
                    <form wire:submit.prevent="submit">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Type</label>
                            <select wire:model="type" class="form-select">
                                <option value="monthly">Monthly (payroll deduction)</option>
                                <option value="voluntary">Voluntary top-up</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Amount (USD)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0.01" wire:model="amount" class="form-control" placeholder="0.00">
                            </div>
                            @error('amount') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Note <span class="text-muted fw-normal small">(optional)</span></label>
                            <input type="text" wire:model="note" class="form-control" maxlength="255" placeholder="e.g. March payroll deduction">
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('loans.dashboard') }}" class="btn btn-link text-muted">Cancel</a>
                            <button type="submit" class="btn btn-success px-4">
                                <i class="bi bi-check-circle me-1"></i> Confirm Contribution
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card bg-light">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted small fw-bold mb-3">Why contribute?</h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Build your loan eligibility</li>
                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Earn share of fund interest</li>
                        <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Help fellow employees</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i> Withdrawable when you have no active loan</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
