<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $fillable = [
        'name',
        'company',
        'contact',
        'status',
        'business_profile',
        'draft_offer',
        'next_follow_up_at',
        'last_contacted_at',
    ];

    protected $casts = [
        'next_follow_up_at' => 'datetime',
        'last_contacted_at' => 'datetime',
    ];
}
