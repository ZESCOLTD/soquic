<div>
    <x-page-header title="Apply for a Loan" subtitle="Borrow up to {{ $fund->max_multiple_of_contribution }}× your contributions at {{ number_format($fund->default_interest_rate, 2) }}% p.a." icon="bi-file-earmark-plus" />

    <x-help-tip page="loans.apply" />

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <x-stat-card label="Your savings" value="${{ number_format((float) $contribBalance, 2) }}" icon="bi-piggy-bank-fill" variant="success" />
                </div>
                <div class="col-6">
                    <x-stat-card label="Max loan" value="${{ number_format((float) $maxLoan, 2) }}" icon="bi-arrow-up-circle-fill" variant="primary" />
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-pencil-square text-primary me-2"></i> Application</div>
                <div class="card-body">
                    <form wire:submit.prevent="submit">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Principal (USD)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="1" wire:model.live.debounce.400ms="principal" class="form-control" placeholder="0.00">
                            </div>
                            @error('principal') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Term (months)</label>
                            <input type="number" min="1" max="{{ $fund->max_term_months }}" wire:model.live.debounce.400ms="termMonths" class="form-control">
                            <small class="text-muted">Up to {{ $fund->max_term_months }} months.</small>
                            @error('termMonths') <small class="text-danger d-block">{{ $message }}</small> @enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Purpose</label>
                            <textarea wire:model="purpose" class="form-control" rows="3" maxlength="500" placeholder="e.g. Medical expense, home repair…"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-send-fill me-1"></i> Submit Application
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-calendar3 text-primary me-2"></i> Repayment Preview</div>
                <div class="card-body">
                    @if (empty($previewSchedule))
                        <x-empty-state icon="bi-calculator" title="Live preview" message="Enter a principal and term to see your installments." />
                    @else
                        <div class="row text-center mb-4 g-2">
                            <div class="col-md-4">
                                <div class="p-3 rounded-3" style="background:#eef2ff;">
                                    <small class="text-muted d-block">Monthly Payment</small>
                                    <h4 class="fw-bold mb-0 text-primary">${{ number_format((float) $previewMonthly, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 rounded-3" style="background:#f0fdf4;">
                                    <small class="text-muted d-block">Total Repayable</small>
                                    <h4 class="fw-bold mb-0 text-success">${{ number_format((float) $previewTotal, 2) }}</h4>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 rounded-3" style="background:#fef3c7;">
                                    <small class="text-muted d-block">Total Interest</small>
                                    <h4 class="fw-bold mb-0 text-warning">${{ number_format((float) $previewTotal - (float) $principal, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                        <div style="max-height: 380px; overflow-y: auto;">
                            <table class="table table-sm">
                                <thead class="sticky-top">
                                    <tr><th>#</th><th>Due Date</th><th class="text-end">Principal</th><th class="text-end">Interest</th><th class="text-end">Total</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($previewSchedule as $row)
                                        <tr>
                                            <td>{{ $row['installment_no'] }}</td>
                                            <td class="small">{{ $row['due_date'] }}</td>
                                            <td class="text-end">${{ number_format((float) $row['principal_due'], 2) }}</td>
                                            <td class="text-end">${{ number_format((float) $row['interest_due'], 2) }}</td>
                                            <td class="text-end fw-bold">${{ number_format((float) $row['total_due'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
