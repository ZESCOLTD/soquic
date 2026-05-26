<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Contribution extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'fund_id', 'user_id', 'type', 'amount', 'member_balance_after', 'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'member_balance_after' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $c) {
            if (empty($c->reference)) {
                $c->reference = 'CN-' . strtoupper(Str::random(10));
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
}
