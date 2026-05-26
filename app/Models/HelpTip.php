<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpTip extends Model
{
    protected $fillable = ['page', 'title', 'body', 'variant', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function for(string $page): ?self
    {
        return static::where('page', $page)->where('is_active', true)->first();
    }
}
