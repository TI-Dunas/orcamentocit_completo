<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GlpiSetting extends Model
{
    protected $fillable = [
        'api_url',
        'app_token',
        'user_token',
        'verify_ssl',
        'active',
    ];

    protected $casts = [
        'verify_ssl' => 'boolean',
        'active' => 'boolean',
        // Criptografado automaticamente usando a APP_KEY da aplicacao
        'user_token' => 'encrypted',
    ];
}
