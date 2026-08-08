<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentEditRequest;
use Illuminate\Support\Facades\Auth;

class DocumentEditRequestController extends Controller
{
    /**
     * Lista as edições propostas por operadores que ainda aguardam
     * aprovação de um administrador.
     */
    public function index()
    {
        $this->ensureAdmin();

        $requests = DocumentEditRequest::with(['document', 'requestedBy'])
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->get();

        return view('edit-requests.index', compact('requests'));
    }

    /**
     * Aprova a edição: aplica o valor proposto no orçamento de verdade.
     */
    public function approve(DocumentEditRequest $editRequest)
    {
        $this->ensureAdmin();

        abort_unless($editRequest->status === 'pending', 409, 'Esta solicitação já foi analisada.');

        $editRequest->document->update([
            $editRequest->field => $editRequest->new_value,
        ]);

        $editRequest->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('status', 'Edição aprovada e aplicada com sucesso.');
    }

    /**
     * Rejeita a edição: o valor proposto é descartado, o orçamento não muda.
     */
    public function reject(DocumentEditRequest $editRequest)
    {
        $this->ensureAdmin();

        abort_unless($editRequest->status === 'pending', 409, 'Esta solicitação já foi analisada.');

        $editRequest->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('status', 'Edição rejeitada.');
    }

    private function ensureAdmin(): void
    {
        abort_unless(optional(Auth::user())->is_admin, 403, 'Apenas administradores podem acessar esta página.');
    }
}
