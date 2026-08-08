<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AllowedSender extends Model
{
    protected $fillable = [
        'email',
        'name',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}
