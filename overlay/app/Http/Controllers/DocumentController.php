<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentEditRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DocumentController extends Controller
{
    /**
     * Exibe a página principal com a tabela de orçamentos, ordenada por
     * data de aprovação (mais recentes primeiro). Aceita um termo de busca
     * (?q=...) que filtra por Nome, Produto, Serviço ou Arquivo de origem,
     * e um período (?date_from=...&date_to=...) que filtra pela Data de
     * Aprovação.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $dateFrom = $request->query('date_from', '');
        $dateTo = $request->query('date_to', '');

        $documents = $this->filteredQuery($search, $dateFrom, $dateTo)
            ->with(['editRequests' => fn ($query) => $query->where('status', 'pending')])
            ->orderBy('document_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('documents.index', compact('documents', 'search', 'dateFrom', 'dateTo'));
    }

    /**
     * Gera um relatório em PDF com os orçamentos do período (e busca, se
     * houver) selecionado na página principal — os mesmos filtros de lá.
     */
    public function report(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $dateFrom = $request->query('date_from', '');
        $dateTo = $request->query('date_to', '');

        $documents = $this->filteredQuery($search, $dateFrom, $dateTo)
            ->orderBy('document_date')
            ->get();

        $totalValue = $documents->sum('value');

        $pdf = Pdf::loadView('documents.report', compact('documents', 'search', 'dateFrom', 'dateTo', 'totalValue'));

        return $pdf->download('relatorio-orcamentos-' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Monta a query com os filtros de busca e período, compartilhada entre
     * a listagem da página principal e a geração do relatório em PDF.
     */
    private function filteredQuery(string $search, string $dateFrom, string $dateTo)
    {
        return Document::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('selb_name', 'like', "%{$search}%")
                        ->orWhere('product_name', 'like', "%{$search}%")
                        ->orWhere('service', 'like', "%{$search}%")
                        ->orWhere('original_filename', 'like', "%{$search}%");
                });
            })
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('document_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('document_date', '<=', $dateTo));
    }

    /**
     * Exclui um registro de orçamento. Restrito a administradores.
     */
    public function destroy(Document $document)
    {
        abort_unless(optional(Auth::user())->is_admin, 403, 'Apenas administradores podem excluir registros.');

        $document->delete();

        return back()->with('status', 'Registro excluído com sucesso.');
    }

    /**
     * Atualiza o Nome e/ou o Serviço de um orçamento já importado. Usado
     * pela edição inline na tabela principal.
     *
     * - Administradores: a alteração é aplicada na hora.
     * - Operadores: a alteração fica pendente, aguardando um administrador
     *   aprovar (veja DocumentEditRequestController). Se já existir uma
     *   proposta pendente para o mesmo campo, ela é atualizada em vez de
     *   criar uma segunda (assim o operador pode corrigir antes de ser
     *   revisado).
     * - Demais usuários: não podem editar.
     *
     * Responde em JSON quando chamado via fetch/AJAX (uso normal da tela).
     */
    public function update(Request $request, Document $document)
    {
        $user = Auth::user();

        abort_unless(optional($user)->canProposeDocumentEdits(), 403, 'Você não tem permissão para editar registros.');

        $validated = $request->validate([
            'selb_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'service' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        if (empty($validated)) {
            return response()->json(['status' => 'noop']);
        }

        if ($user->editsApplyImmediately()) {
            $document->update($validated);

            if ($request->wantsJson()) {
                return response()->json(['status' => 'ok']);
            }

            return back()->with('status', 'Registro atualizado com sucesso.');
        }

        // Operador: não aplica direto, cria/atualiza uma solicitação pendente.
        foreach ($validated as $field => $newValue) {
            DocumentEditRequest::updateOrCreate(
                ['document_id' => $document->id, 'field' => $field, 'status' => 'pending'],
                [
                    'old_value' => $document->{$field},
                    'new_value' => $newValue,
                    'requested_by' => $user->id,
                ]
            );
        }

        if ($request->wantsJson()) {
            return response()->json(['status' => 'pending']);
        }

        return back()->with('status', 'Alteração enviada para aprovação de um administrador.');
    }
}
