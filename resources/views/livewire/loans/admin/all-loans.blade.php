<div>
    <x-page-header title="All Loans" subtitle="Browse the complete loan portfolio." icon="bi-list-ul" />

    <x-help-tip page="loans.admin.all" />

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" wire:model.live.debounce.400ms="search" class="form-control" placeholder="Search by reference, name, email or employee no.">
                    </div>
                </div>
                <div class="col-md-5">
                    <select wire:model.live="statusFilter" class="form-select">
                        <option value="">All statuses</option>
                        @foreach (['pending','approved','rejected','disbursed','active','closed','defaulted'] as $s)
                            <option value="{{ $s }}">{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            @if ($loans->isEmpty())
                <x-empty-state icon="bi-search" title="No matches" message="Try a different search or status filter." />
            @else
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Ref</th><th>Member</th><th class="text-end">Principal</th><th class="text-end">Outstanding</th><th>Term</th><th>Rate</th><th>Status</th><th>Applied</th></tr></thead>
                        <tbody>
                            @foreach ($loans as $loan)
                                <tr>
                                    <td><code class="small">{{ $loan->reference }}</code></td>
                                    <td>{{ $loan->user?->name }}<br><small class="text-muted">{{ $loan->user?->employee_no ?? $loan->user?->email }}</small></td>
                                    <td class="text-end">${{ number_format($loan->principal, 2) }}</td>
                                    <td class="text-end fw-semibold">${{ number_format((float) $loan->outstandingTotal(), 2) }}</td>
                                    <td>{{ $loan->term_months }} mo</td>
                                    <td>{{ number_format($loan->interest_rate, 2) }}%</td>
                                    <td><x-status-badge :status="$loan->status" /></td>
                                    <td class="small">{{ $loan->applied_at?->format('M j, Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($loans->hasPages())
            <div class="card-footer bg-white">{{ $loans->links() }}</div>
        @endif
    </div>
</div>
