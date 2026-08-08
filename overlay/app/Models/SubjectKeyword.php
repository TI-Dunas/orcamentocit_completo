<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubjectKeyword extends Model
{
    protected $fillable = [
        'keyword',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}
