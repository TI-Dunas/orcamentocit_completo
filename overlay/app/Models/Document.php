<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_name',
        'service',
        'value',
        'document_date',
        'approved',
        'original_filename',
        'selb_name',
    ];

    protected $casts = [
        'document_date' => 'date',
        'value' => 'decimal:2',
        'approved' => 'boolean',
    ];

    public function editRequests()
    {
        return $this->hasMany(DocumentEditRequest::class);
    }

    /**
     * A edição pendente (se houver) para um campo específico deste
     * orçamento - usado para mostrar "Aguardando aprovação: X" na tela.
     */
    public function pendingEditFor(string $field): ?DocumentEditRequest
    {
        return $this->editRequests
            ->where('field', $field)
            ->where('status', 'pending')
            ->first();
    }
}
