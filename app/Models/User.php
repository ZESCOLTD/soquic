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
        'name',
        'email',
        'password',
        'is_admin',
        'employee_no',
        'monthly_salary',
    ];

    protected $appends = ['contribution_balance'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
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
        return (bool) $this->is_admin;
    }

    public function getContributionBalanceAttribute(): string
    {
        $latest = $this->contributions()->latest('id')->first();
        return $latest ? (string) $latest->member_balance_after : '0.00';
    }
}
