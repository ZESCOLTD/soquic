<div>
    <x-page-header title="Fund Overview" subtitle="Health of the employee revolving loan fund." icon="bi-bank2">
        <x-slot:actions>
            <a href="{{ route('loans.admin.applications') }}" class="btn btn-warning" data-tour="admin-review-btn">
                <i class="bi bi-inbox-fill me-1"></i> Review Applications
                <span class="badge bg-dark ms-1">{{ $stats['pending_loans'] + $stats['approved_loans'] + $stats['queued_loans'] }}</span>
                @if ($stats['queued_loans'])
                    <span class="badge bg-danger ms-1" title="Buy-outs waiting on fund liquidity">{{ $stats['queued_loans'] }} queued</span>
                @endif
            </a>
            <a href="{{ route('loans.admin.all') }}" class="btn btn-outline-primary"><i class="bi bi-list-ul me-1"></i> All Loans</a>
        </x-slot:actions>
    </x-page-header>

    <x-help-tip page="loans.admin.fund" />

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <x-stat-card label="Available Balance" value="${{ number_format($fund->available_balance, 2) }}" icon="bi-piggy-bank-fill" variant="primary" />
        </div>
        <div class="col-md-3 col-6">
            <x-stat-card label="Total Contributions" value="${{ number_format($fund->total_contributions, 2) }}" icon="bi-cash-stack" variant="success" />
        </div>
        <div class="col-md-3 col-6">
            <x-stat-card label="Total Disbursed" value="${{ number_format($fund->total_disbursed, 2) }}" icon="bi-send-fill" variant="warning" />
        </div>
        <div class="col-md-3 col-6">
            <x-stat-card label="Interest Earned" value="${{ number_format($fund->total_interest_earned, 2) }}" icon="bi-graph-up-arrow" variant="dark" />
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach ([
            ['Members', $stats['members'], 'bi-people-fill', 'text-secondary'],
            ['Contributors', $stats['contributors'], 'bi-person-check-fill', 'text-success'],
            ['Pending', $stats['pending_loans'], 'bi-hourglass-split', 'text-warning'],
            ['Approved', $stats['approved_loans'], 'bi-check2-square', 'text-info'],
            ['Queued', $stats['queued_loans'], 'bi-pause-circle-fill', 'text-danger'],
            ['Active', $stats['active_loans'], 'bi-activity', 'text-primary'],
            ['Closed', $stats['closed_loans'], 'bi-check-circle-fill', 'text-dark'],
        ] as $row)
            <div class="col-md-2 col-6" @if($row[0] === 'Queued') data-tour="admin-queued-tile" @endif>
                <div class="card text-center h-100">
                    <div class="card-body py-3">
                        <i class="bi {{ $row[2] }} {{ $row[3] }} fs-3"></i>
                        <div class="small text-muted mt-1">{{ $row[0] }}</div>
                        <h4 class="fw-bold mb-0">{{ $row[1] }}</h4>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-clock-history text-success me-2"></i> Recent Contributions</div>
                <div class="card-body p-0">
                    @if ($recentContributions->isEmpty())
                        <x-empty-state icon="bi-piggy-bank" title="No contributions yet" />
                    @else
                        <table class="table">
                            <thead><tr><th>Date</th><th>Member</th><th>Type</th><th class="text-end">Amount</th></tr></thead>
                            <tbody>
                                @foreach ($recentContributions as $c)
                                    <tr>
                                        <td class="small text-muted">{{ $c->created_at->format('M j') }}</td>
                                        <td>{{ $c->user?->name ?? '—' }}</td>
                                        <td><span class="status-pill {{ $c->type === 'withdrawal' ? 'status-rejected' : 'status-paid' }}">{{ $c->type }}</span></td>
                                        <td class="text-end fw-semibold">${{ number_format($c->amount, 2) }}</td>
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
                <div class="card-header"><i class="bi bi-wallet2 text-primary me-2"></i> Recent Loans</div>
                <div class="card-body p-0">
                    @if ($recentLoans->isEmpty())
                        <x-empty-state icon="bi-wallet2" title="No loans yet" />
                    @else
                        <table class="table">
                            <thead><tr><th>Ref</th><th>Member</th><th class="text-end">Principal</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($recentLoans as $l)
                                    <tr>
                                        <td><code class="small">{{ $l->reference }}</code></td>
                                        <td>{{ $l->user?->name ?? '—' }}</td>
                                        <td class="text-end">${{ number_format($l->principal, 2) }}</td>
                                        <td><x-status-badge :status="$l->status" /></td>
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
