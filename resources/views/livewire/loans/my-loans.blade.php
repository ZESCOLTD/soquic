<div>
    <x-page-header title="My Loans" subtitle="Track every loan, see schedules, make repayments." icon="bi-wallet2">
        <x-slot:actions>
            <a href="{{ route('loans.apply') }}" class="btn btn-primary"><i class="bi bi-file-earmark-plus me-1"></i> New Loan</a>
        </x-slot:actions>
    </x-page-header>

    <x-help-tip page="loans.my" />

    @forelse ($loans as $loan)
        @php
            $total = (float) $loan->total_repayable;
            $outstanding = (float) $loan->outstandingTotal();
            $paidPct = $total > 0 ? round((($total - $outstanding) / $total) * 100) : 0;
        @endphp
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-receipt text-primary"></i>
                    <code>{{ $loan->reference }}</code>
                    <x-status-badge :status="$loan->status" />
                </div>
                <button class="btn btn-sm btn-outline-secondary" wire:click="toggle({{ $loan->id }})">
                    <i class="bi {{ $expandedLoanId === $loan->id ? 'bi-chevron-up' : 'bi-chevron-down' }}"></i>
                    {{ $expandedLoanId === $loan->id ? 'Hide schedule' : 'View schedule' }}
                </button>
            </div>
            <div class="card-body">
                <div class="row text-center mb-3 g-2">
                    <div class="col-6 col-md"><small class="text-muted d-block">Principal</small><strong>${{ number_format($loan->principal, 2) }}</strong></div>
                    <div class="col-6 col-md"><small class="text-muted d-block">Rate</small><strong>{{ number_format($loan->interest_rate, 2) }}%</strong></div>
                    <div class="col-6 col-md"><small class="text-muted d-block">Term</small><strong>{{ $loan->term_months }} mo</strong></div>
                    <div class="col-6 col-md"><small class="text-muted d-block">Monthly</small><strong>${{ number_format($loan->monthly_payment, 2) }}</strong></div>
                    <div class="col-6 col-md"><small class="text-muted d-block">Outstanding</small><strong class="text-danger">${{ number_format($outstanding, 2) }}</strong></div>
                </div>

                @if (in_array($loan->status, ['active', 'disbursed', 'closed']))
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Repaid {{ $paidPct }}% of total</span>
                        <span>${{ number_format($total - $outstanding, 2) }} / ${{ number_format($total, 2) }}</span>
                    </div>
                    <div class="progress mb-3"><div class="progress-bar" style="width: {{ $paidPct }}%"></div></div>
                @endif

                @if ($loan->purpose)
                    <p class="text-muted small mb-1"><i class="bi bi-bookmark text-secondary me-1"></i> <strong>Purpose:</strong> {{ $loan->purpose }}</p>
                @endif
                @if ($loan->decision_note)
                    <p class="text-muted small mb-1"><i class="bi bi-chat-left-text text-secondary me-1"></i> <strong>Note:</strong> {{ $loan->decision_note }}</p>
                @endif

                @if (in_array($loan->status, ['active', 'disbursed']))
                    <div class="text-end mt-2">
                        <a href="{{ route('loans.repay', ['loan' => $loan->id]) }}" class="btn btn-sm btn-warning">
                            <i class="bi bi-cash-coin me-1"></i> Make Repayment
                        </a>
                    </div>
                @endif

                @if ($expandedLoanId === $loan->id && $loan->repayments->isNotEmpty())
                    <hr>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>#</th><th>Due</th><th class="text-end">Principal</th><th class="text-end">Interest</th><th class="text-end">Total Due</th><th class="text-end">Paid</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($loan->repayments as $r)
                                    <tr>
                                        <td>{{ $r->installment_no }}</td>
                                        <td class="small">{{ $r->due_date->format('Y-m-d') }}</td>
                                        <td class="text-end">${{ number_format($r->principal_due, 2) }}</td>
                                        <td class="text-end">${{ number_format($r->interest_due, 2) }}</td>
                                        <td class="text-end">${{ number_format($r->total_due, 2) }}</td>
                                        <td class="text-end">${{ number_format($r->amount_paid, 2) }}</td>
                                        <td><x-status-badge :status="$r->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="card">
            <div class="card-body">
                <x-empty-state icon="bi-wallet2" title="No loans yet" message="You haven't taken any loans. Contribute first, then apply.">
                    <x-slot:action>
                        <a href="{{ route('loans.apply') }}" class="btn btn-primary"><i class="bi bi-file-earmark-plus me-1"></i> Apply now</a>
                    </x-slot:action>
                </x-empty-state>
            </div>
        </div>
    @endforelse
</div>
