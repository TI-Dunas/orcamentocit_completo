<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NameSearchKey extends Model
{
    protected $fillable = [
        'keyword',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}
