<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fund extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'total_contributions',
        'total_disbursed',
        'total_repaid_principal',
        'total_interest_earned',
        'available_balance',
        'default_interest_rate',
        'max_term_months',
        'max_multiple_of_contribution',
    ];

    protected $casts = [
        'total_contributions' => 'decimal:2',
        'total_disbursed' => 'decimal:2',
        'total_repaid_principal' => 'decimal:2',
        'total_interest_earned' => 'decimal:2',
        'available_balance' => 'decimal:2',
        'default_interest_rate' => 'decimal:2',
        'max_multiple_of_contribution' => 'decimal:2',
    ];

    public static function primary(): self
    {
        return static::query()->orderBy('id')->firstOrFail();
    }

    public function contributions()
    {
        return $this->hasMany(Contribution::class);
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }
}
