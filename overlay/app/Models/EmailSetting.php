<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailSetting extends Model
{
    protected $fillable = [
        'imap_host',
        'imap_port',
        'imap_encryption',
        'username',
        'password',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
        // Criptografado automaticamente usando a APP_KEY da aplicação
        'password' => 'encrypted',
    ];
}
