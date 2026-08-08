<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentEditRequest extends Model
{
    protected $fillable = [
        'document_id',
        'field',
        'old_value',
        'new_value',
        'requested_by',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    /**
     * Nome amigável do campo, para exibir na tela de aprovações.
     */
    public static function fieldLabel(string $field): string
    {
        return match ($field) {
            'selb_name' => 'Nome',
            'service' => 'Serviço',
            default => $field,
        };
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
