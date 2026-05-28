<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Loan extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'fund_id', 'user_id', 'type', 'principal', 'interest_rate', 'term_months',
        'monthly_payment', 'total_repayable', 'principal_outstanding', 'interest_outstanding',
        'purpose', 'external_lender', 'external_account_number', 'external_balance',
        'external_rate', 'settlement_letter_path', 'external_settlement_ref',
        'status', 'applied_at', 'approved_at', 'approved_by', 'decision_note',
        'disbursed_at', 'queued_at', 'queue_reason', 'closed_at',
    ];

    protected $casts = [
        'principal' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'external_balance' => 'decimal:2',
        'external_rate' => 'decimal:2',
        'monthly_payment' => 'decimal:2',
        'total_repayable' => 'decimal:2',
        'principal_outstanding' => 'decimal:2',
        'interest_outstanding' => 'decimal:2',
        'applied_at' => 'datetime',
        'approved_at' => 'datetime',
        'disbursed_at' => 'datetime',
        'queued_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $l) {
            if (empty($l->reference)) {
                $l->reference = 'LN-' . strtoupper(Str::random(10));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class)->orderBy('installment_no');
    }

    public function outstandingTotal(): string
    {
        return bcadd((string) $this->principal_outstanding, (string) $this->interest_outstanding, 2);
    }

    public function isBuyout(): bool
    {
        return $this->type === 'buyout';
    }

    public function isQueued(): bool
    {
        return $this->status === 'queued';
    }
}
