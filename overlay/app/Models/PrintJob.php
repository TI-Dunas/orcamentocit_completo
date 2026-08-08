<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintJob extends Model
{
    protected $fillable = [
        'printer_name',
        'user_name',
        'document_name',
        'pages',
        'copies',
        'color',
        'source_computer',
        'event_record_id',
        'printed_at',
    ];

    protected $casts = [
        'color' => 'boolean',
        'printed_at' => 'datetime',
    ];
}
