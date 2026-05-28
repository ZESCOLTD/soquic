<div>
    <x-page-header title="Loan Dashboard" subtitle="Welcome back, {{ auth()->user()->name }}" icon="bi-grid-1x2-fill">
        <x-slot:actions>
            <a href="{{ route('loans.contribute') }}" class="btn btn-success"><i class="bi bi-piggy-bank-fill me-1"></i> Contribute</a>
            <a href="{{ route('loans.apply') }}" class="btn btn-primary"><i class="bi bi-file-earmark-plus me-1"></i> Apply for Loan</a>
            <a href="{{ route('loans.buyout') }}" class="btn btn-warning"><i class="bi bi-bank2 me-1"></i> Buy Out Bank Loan</a>
        </x-slot:actions>
    </x-page-header>

    <x-help-tip page="loans.dashboard" />

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-stat-card
                label="Your Contributions"
                value="${{ number_format((float) $contributionBalance, 2) }}"
                foot="Max borrowable ${{ number_format((float) $maxLoan, 2) }}"
                icon="bi-piggy-bank-fill"
                variant="success" />
        </div>
        <div class="col-md-4">
            <x-stat-card
                label="Fund Available"
                value="${{ number_format($fund->available_balance, 2) }}"
                foot="Pool total ${{ number_format($fund->total_contributions, 2) }}"
                icon="bi-bank2"
                variant="primary" />
        </div>
        <div class="col-md-4">
            <x-stat-card
                label="Interest Rate"
                value="{{ number_format($fund->default_interest_rate, 2) }}%"
                foot="Annual · Max term {{ $fund->max_term_months }} months"
                icon="bi-graph-up-arrow"
                variant="dark" />
        </div>
    </div>

    @if ($activeLoan)
        @php
            $totalRepayable = (float) $activeLoan->total_repayable;
            $outstanding = (float) $activeLoan->outstandingTotal();
            $paidPct = $totalRepayable > 0 ? round((($totalRepayable - $outstanding) / $totalRepayable) * 100) : 0;
        @endphp
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-wallet2 text-primary me-2"></i> Active Loan <code class="ms-2">{{ $activeLoan->reference }}</code></span>
                <x-status-badge :status="$activeLoan->status" />
            </div>
            <div class="card-body">
                <div class="row text-center mb-3 g-3">
                    <div class="col-6 col-md-3"><small class="text-muted d-block">Principal</small><strong>${{ number_format($activeLoan->principal, 2) }}</strong></div>
                    <div class="col-6 col-md-3"><small class="text-muted d-block">Outstanding</small><strong class="text-danger">${{ number_format($outstanding, 2) }}</strong></div>
                    <div class="col-6 col-md-3"><small class="text-muted d-block">Monthly</small><strong>${{ number_format($activeLoan->monthly_payment, 2) }}</strong></div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted d-block">Next Due</small>
                        @if ($nextDue)
                            <strong>{{ $nextDue->due_date->format('M j') }}</strong>
                            <div class="small text-muted">${{ number_format($nextDue->total_due - $nextDue->amount_paid, 2) }}</div>
                        @else
                            <strong>—</strong>
                        @endif
                    </div>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-1">
                    <span>Repayment progress</span><span>{{ $paidPct }}%</span>
                </div>
                <div class="progress mb-3"><div class="progress-bar" role="progressbar" style="width: {{ $paidPct }}%"></div></div>
                <div class="text-end">
                    <a href="{{ route('loans.repay', ['loan' => $activeLoan->id]) }}" class="btn btn-sm btn-warning"><i class="bi bi-cash-coin me-1"></i> Make Repayment</a>
                    <a href="{{ route('loans.my') }}" class="btn btn-sm btn-outline-secondary">View Schedule</a>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-clock-history text-success me-2"></i> Recent Contributions</div>
                <div class="card-body p-0">
                    @if ($recentContributions->isEmpty())
                        <x-empty-state icon="bi-piggy-bank" title="No contributions yet" message="Start contributing to unlock borrowing capacity.">
                            <x-slot:action>
                                <a href="{{ route('loans.contribute') }}" class="btn btn-sm btn-success">Make first contribution</a>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        <table class="table">
                            <thead><tr><th>Date</th><th>Ref</th><th>Type</th><th class="text-end">Amount</th><th class="text-end">Balance</th></tr></thead>
                            <tbody>
                                @foreach ($recentContributions as $c)
                                    <tr>
                                        <td class="small text-muted">{{ $c->created_at->format('M j') }}</td>
                                        <td><code class="small">{{ $c->reference }}</code></td>
                                        <td><span class="status-pill {{ $c->type === 'withdrawal' ? 'status-rejected' : 'status-paid' }}">{{ $c->type }}</span></td>
                                        <td class="text-end">${{ number_format($c->amount, 2) }}</td>
                                        <td class="text-end fw-semibold">${{ number_format($c->member_balance_after, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-wallet2 text-primary me-2"></i> My Loans</div>
                <div class="card-body p-0">
                    @if ($loans->isEmpty())
                        <x-empty-state icon="bi-wallet2" title="No loans yet" message="Once you've contributed, you can apply for a loan up to {{ $fund->max_multiple_of_contribution }}× your balance.">
                            <x-slot:action>
                                <a href="{{ route('loans.apply') }}" class="btn btn-sm btn-primary">Apply for a loan</a>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        <table class="table">
                            <thead><tr><th>Ref</th><th class="text-end">Principal</th><th>Status</th><th class="text-end">Outstanding</th></tr></thead>
                            <tbody>
                                @foreach ($loans as $loan)
                                    <tr>
                                        <td><a href="{{ route('loans.my') }}" class="text-decoration-none"><code class="small">{{ $loan->reference }}</code></a></td>
                                        <td class="text-end">${{ number_format($loan->principal, 2) }}</td>
                                        <td><x-status-badge :status="$loan->status" /></td>
                                        <td class="text-end fw-semibold">${{ number_format((float) $loan->outstandingTotal(), 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
