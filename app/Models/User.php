<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'firstname', 'middlename', 'lastname',
        'email', 'password',
        'is_admin', 'is_super', 'employee_no', 'monthly_salary',
        'nrc', 'dob', 'sex', 'mobile_no',
        'bu_code', 'cc_code', 'bu_name', 'cc_name',
        'directorate', 'division', 'location', 'functional_section', 'station',
        'position', 'job_code', 'job_title', 'grade', 'contract_type',
    ];

    protected $appends = ['contribution_balance'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
        'is_super' => 'boolean',
    ];

    public function contributions()
    {
        return $this->hasMany(Contribution::class);
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    public function isAdmin(): bool
    {
        return (bool) ($this->is_admin || $this->is_super);
    }

    public function isSuper(): bool
    {
        return (bool) $this->is_super;
    }

    public function getContributionBalanceAttribute(): string
    {
        $latest = $this->contributions()->latest('id')->first();
        return $latest ? (string) $latest->member_balance_after : '0.00';
    }
}
