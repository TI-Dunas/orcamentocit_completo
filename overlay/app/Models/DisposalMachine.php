<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisposalMachine extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'name',
        'description',
        'reason',
        'value',
        'disposal_date',
        'technician_name',
        'disposal_company',
        'created_by',
    ];

    protected $casts = [
        'disposal_date' => 'date',
        'value' => 'decimal:2',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
