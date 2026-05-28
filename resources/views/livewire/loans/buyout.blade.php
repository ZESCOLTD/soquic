<div>
    <x-page-header
        title="Consolidate a Bank Loan"
        subtitle="We pay off your bank — you repay the staff fund at {{ number_format($fund->default_interest_rate, 2) }}% p.a. and keep the interest in-house."
        icon="bi-bank2" />

    <x-help-tip page="loans.buyout" />

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-pencil-square text-primary me-2"></i> Buy-out request</div>
                <div class="card-body">
                    <form wire:submit.prevent="submit" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">External lender</label>
                            <input type="text" wire:model="externalLender" class="form-control" placeholder="e.g. Standard Chartered Bank">
                            @error('externalLender') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Loan / account number at the bank</label>
                            <input type="text" wire:model="externalAccountNumber" class="form-control" placeholder="e.g. 0100123456789">
                            @error('externalAccountNumber') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Payoff balance (USD)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" min="1" wire:model.live.debounce.400ms="externalBalance" class="form-control" placeholder="0.00">
                                </div>
                                @error('externalBalance') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Bank's rate (% p.a.)</label>
                                <input type="number" step="0.01" min="0" max="100" wire:model.live.debounce.400ms="externalRate" class="form-control">
                                @error('externalRate') <small class="text-danger d-block">{{ $message }}</small> @enderror
                            </div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label fw-semibold">New term with the staff fund (months)</label>
                            <input type="number" min="1" max="{{ $fund->max_term_months }}" wire:model.live.debounce.400ms="termMonths" class="form-control">
                            <small class="text-muted">Up to {{ $fund->max_term_months }} months at {{ number_format($fund->default_interest_rate, 2) }}% p.a.</small>
                            @error('termMonths') <small class="text-danger d-block">{{ $message }}</small> @enderror
                        </div>

                        <div class="mt-3">
                            <label class="form-label fw-semibold">Bank settlement quotation <span class="text-muted">(optional, PDF/JPG/PNG)</span></label>
                            <input type="file" wire:model="settlementLetter" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted">Upload a recent payoff letter from your bank so admin can verify the figure.</small>
                            @error('settlementLetter') <small class="text-danger d-block">{{ $message }}</small> @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mt-4" data-tour="buyout-submit">
                            <i class="bi bi-send-fill me-1"></i> Submit buy-out request
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100" data-tour="buyout-savings">
                <div class="card-header"><i class="bi bi-piggy-bank-fill text-success me-2"></i> Your savings</div>
                <div class="card-body">
                    @if ($externalBalance <= 0 || $termMonths < 1)
                        <x-empty-state icon="bi-calculator" title="Live savings preview"
                            message="Enter your bank payoff balance, the bank's rate, and a term to see how much interest stays in your pocket." />
                    @else
                        <div class="row text-center g-2 mb-4">
                            <div class="col-md-4">
                                <div class="p-3 rounded-3" style="background:#fef2f2;">
                                    <small class="text-muted d-block">Bank interest</small>
                                    <h4 class="fw-bold mb-0 text-danger">${{ number_format((float) $saving['bank_total_interest'], 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 rounded-3" style="background:#eef2ff;">
                                    <small class="text-muted d-block">Staff fund interest</small>
                                    <h4 class="fw-bold mb-0 text-primary">${{ number_format((float) $saving['house_total_interest'], 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 rounded-3" style="background:#ecfdf5;">
                                    <small class="text-muted d-block">You save</small>
                                    <h4 class="fw-bold mb-0 text-success">${{ number_format((float) $saving['saving'], 2) }}</h4>
                                </div>
                            </div>
                        </div>

                        <div class="alert help-tip alert-success d-flex align-items-start gap-2">
                            <i class="bi bi-cash-coin"></i>
                            <div>
                                Switching to the staff fund will save you about
                                <strong>${{ number_format((float) $saving['saving'], 2) }}</strong> in interest over
                                {{ $termMonths }} months. Your new monthly payment will be about
                                <strong>${{ number_format((float) $previewMonthly, 2) }}</strong>.
                            </div>
                        </div>

                        <ul class="list-unstyled small text-muted mb-0 mt-3">
                            <li class="mb-2"><i class="bi bi-1-circle text-primary me-2"></i> Upload your bank's settlement quotation above.</li>
                            <li class="mb-2"><i class="bi bi-2-circle text-primary me-2"></i> Admin verifies the payoff figure and approves.</li>
                            <li class="mb-2"><i class="bi bi-3-circle text-primary me-2"></i> The fund wires the payoff <strong>directly to your bank</strong> — you never touch the cash.</li>
                            <li class="mb-2"><i class="bi bi-4-circle text-primary me-2"></i> Payroll switches your monthly deduction from the bank to the staff fund.</li>
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
