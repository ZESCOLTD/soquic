<div>
    <x-page-header title="Loan Applications" subtitle="Approve, reject, and disburse loan requests." icon="bi-inbox-fill" />

    <x-help-tip page="loans.admin.applications" />

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0"><i class="bi bi-hourglass-split text-warning me-2"></i> Pending decisions
            <span class="badge bg-warning text-dark ms-1">{{ $pending->count() }}</span>
        </h5>
    </div>

    @if ($pending->isEmpty())
        <div class="card mb-4"><div class="card-body">
            <x-empty-state icon="bi-check2-circle" title="Inbox zero" message="No pending applications waiting." />
        </div></div>
    @else
        @foreach ($pending as $loan)
            <div class="card mb-3" style="border-left: 4px solid #f59e0b;">
                <div class="card-body">
                    <div class="row align-items-center g-3">
                        <div class="col-md-4">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-warning bg-opacity-25 d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                                    <i class="bi bi-person-fill text-warning"></i>
                                </div>
                                <div>
                                    <strong>{{ $loan->user?->name }}</strong><br>
                                    <small class="text-muted">{{ $loan->user?->employee_no ?? $loan->user?->email }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-2"><small class="text-muted d-block">Principal</small><strong>${{ number_format($loan->principal, 2) }}</strong></div>
                        <div class="col-6 col-md-2"><small class="text-muted d-block">Term</small><strong>{{ $loan->term_months }} mo</strong></div>
                        <div class="col-md-4 text-md-end"><code class="small text-muted">{{ $loan->reference }}</code></div>
                    </div>
                    @if ($loan->purpose)
                        <div class="mt-3 p-2 bg-light rounded small">
                            <i class="bi bi-bookmark text-muted me-1"></i> <strong>Purpose:</strong> {{ $loan->purpose }}
                        </div>
                    @endif
                    @if ($loan->isBuyout())
                        <div class="mt-3 p-3 rounded-3" style="background:#fffbeb; border:1px solid #fde68a;">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-bank2 text-warning"></i>
                                <strong class="text-warning">Bank loan buy-out</strong>
                            </div>
                            <div class="row g-2 small">
                                <div class="col-md-4"><span class="text-muted">Lender:</span> <strong>{{ $loan->external_lender }}</strong></div>
                                <div class="col-md-4"><span class="text-muted">Bank account:</span> <code>{{ $loan->external_account_number }}</code></div>
                                <div class="col-md-2"><span class="text-muted">Bank rate:</span> <strong>{{ $loan->external_rate ? number_format($loan->external_rate, 2) . '%' : '—' }}</strong></div>
                                <div class="col-md-2">
                                    @if ($loan->settlement_letter_path)
                                        <a href="{{ route('loans.admin.settlement-letter', $loan) }}" target="_blank" class="btn btn-sm btn-outline-warning"><i class="bi bi-file-earmark-pdf me-1"></i> Letter</a>
                                    @else
                                        <span class="text-danger small"><i class="bi bi-exclamation-triangle"></i> No letter</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                    <div class="row g-2 mt-2">
                        <div class="col-md-7">
                            <input type="text" wire:model="notes.{{ $loan->id }}" class="form-control form-control-sm" placeholder="Decision note (optional)">
                        </div>
                        <div class="col-md-5 text-md-end d-flex gap-1 justify-content-md-end">
                            <button class="btn btn-sm btn-success" wire:click="approve({{ $loan->id }})">
                                <i class="bi bi-check-lg"></i> Approve
                            </button>
                            <button class="btn btn-sm btn-outline-danger" wire:click="reject({{ $loan->id }})" wire:confirm="Reject this loan?">
                                <i class="bi bi-x-lg"></i> Reject
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    <h5 class="mt-4 mb-3"><i class="bi bi-check2-square text-info me-2"></i> Approved — ready to disburse
        <span class="badge bg-info ms-1">{{ $approved->count() }}</span>
    </h5>    <div class="card">
        <div class="card-body p-0">
            @if ($approved->isEmpty())
                <x-empty-state icon="bi-send" title="Nothing to disburse" message="Approve a pending loan to queue it for disbursement." />
            @else
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Ref</th><th>Member</th><th class="text-end">Principal</th><th>Term</th><th>Approved</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($approved as $loan)
                                <tr>
                                    <td><code class="small">{{ $loan->reference }}</code>
                                        @if ($loan->isBuyout()) <span class="badge bg-warning text-dark ms-1">BUY-OUT</span> @endif
                                    </td>
                                    <td>{{ $loan->user?->name }}<br><small class="text-muted">{{ $loan->user?->employee_no }}</small></td>
                                    <td class="text-end">${{ number_format($loan->principal, 2) }}
                                        @if ($loan->isBuyout()) <br><small class="text-muted">to {{ $loan->external_lender }}</small> @endif
                                    </td>
                                    <td>{{ $loan->term_months }} mo</td>
                                    <td class="small">{{ $loan->approved_at?->format('M j, Y') }}</td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-primary" wire:click="disburse({{ $loan->id }})" wire:confirm="Disburse {{ $loan->reference }}?">
                                            <i class="bi bi-send-fill me-1"></i> Disburse
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <h5 class="mt-4 mb-3"><i class="bi bi-pause-circle-fill text-secondary me-2"></i> Queued — waiting on fund liquidity
        <span class="badge bg-secondary ms-1" data-tour="admin-queued-section">{{ $queued->count() }}</span>
        @if ($queued->count())
            <button class="btn btn-sm btn-outline-secondary ms-2" wire:click="processQueue" wire:confirm="Try to release queued loans now?">
                <i class="bi bi-arrow-clockwise me-1"></i> Try release now
            </button>
        @endif
    </h5>
    <div class="card">
        <div class="card-body p-0">
            @if ($queued->isEmpty())
                <x-empty-state icon="bi-pause-circle" title="Nothing queued" message="All approved loans were funded immediately." />
            @else
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Ref</th><th>Member</th><th class="text-end">Principal</th><th>Queued</th><th>Reason</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($queued as $loan)
                                <tr>
                                    <td><code class="small">{{ $loan->reference }}</code>
                                        @if ($loan->isBuyout()) <span class="badge bg-warning text-dark ms-1">BUY-OUT</span> @endif
                                    </td>
                                    <td>{{ $loan->user?->name }}<br><small class="text-muted">{{ $loan->user?->employee_no }}</small></td>
                                    <td class="text-end">${{ number_format($loan->principal, 2) }}
                                        @if ($loan->isBuyout()) <br><small class="text-muted">to {{ $loan->external_lender }}</small> @endif
                                    </td>
                                    <td class="small">{{ $loan->queued_at?->diffForHumans() }}</td>
                                    <td class="small text-muted">{{ $loan->queue_reason }}</td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary" wire:click="disburse({{ $loan->id }})" wire:confirm="Retry disbursement for {{ $loan->reference }}?">
                                            <i class="bi bi-arrow-clockwise me-1"></i> Retry
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
