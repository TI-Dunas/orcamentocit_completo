<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LdapSetting extends Model
{
    protected $fillable = [
        'host',
        'port',
        'use_ldaps',
        'ignore_cert_validation',
        'base_dn',
        'bind_dn',
        'bind_password',
        'account_domain',
        'active',
    ];

    protected $casts = [
        'use_ldaps' => 'boolean',
        'ignore_cert_validation' => 'boolean',
        'active' => 'boolean',
        // Criptografado automaticamente usando a APP_KEY da aplicacao
        'bind_password' => 'encrypted',
    ];
}
