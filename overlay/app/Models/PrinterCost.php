<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrinterCost extends Model
{
    protected $fillable = [
        'printer_name',
        'cost_per_page',
        'cost_per_page_color',
    ];

    protected $casts = [
        'cost_per_page' => 'decimal:4',
        'cost_per_page_color' => 'decimal:4',
    ];
}
