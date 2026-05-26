<div>
    <x-page-header title="Make a Repayment" subtitle="Pay off your loan installment-by-installment." icon="bi-cash-coin" />

    <div class="row g-4">
        <div class="col-lg-7">
            <x-help-tip page="loans.repay" />

            <div class="card">
                <div class="card-header"><i class="bi bi-wallet2 text-warning me-2"></i> Repayment details</div>
                <div class="card-body">
                    @if ($loans->isEmpty())
                        <x-empty-state icon="bi-check-circle" title="No active loans" message="You have nothing to repay right now. Nice work!">
                            <x-slot:action>
                                <a href="{{ route('loans.dashboard') }}" class="btn btn-sm btn-primary">Back to dashboard</a>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        <form wire:submit.prevent="submit">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Loan</label>
                                <select wire:model="loanId" class="form-select">
                                    <option value="">-- choose loan --</option>
                                    @foreach ($loans as $l)
                                        <option value="{{ $l->id }}">
                                            {{ $l->reference }} — outstanding ${{ number_format((float) $l->outstandingTotal(), 2) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('loanId') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Amount (USD)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" min="0.01" wire:model="amount" class="form-control" placeholder="0.00">
                                </div>
                                @error('amount') <small class="text-danger">{{ $message }}</small> @enderror
                                <small class="text-muted"><i class="bi bi-info-circle me-1"></i> Applied to the oldest installment first — interest, then principal.</small>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Note <span class="text-muted fw-normal small">(optional)</span></label>
                                <input type="text" wire:model="note" class="form-control" maxlength="255">
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="{{ route('loans.my') }}" class="btn btn-link text-muted">Cancel</a>
                                <button type="submit" class="btn btn-warning px-4">
                                    <i class="bi bi-check-circle me-1"></i> Submit Repayment
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card bg-light">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted small fw-bold mb-3">How repayments work</h6>
                    <ol class="small mb-0">
                        <li class="mb-2">Pick the loan you want to pay against.</li>
                        <li class="mb-2">Enter any amount up to or beyond a full installment.</li>
                        <li class="mb-2">Interest is settled first, then principal — oldest installment first.</li>
                        <li>When everything is paid, the loan auto-closes and funds return to the pool.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>
