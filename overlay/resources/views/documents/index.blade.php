@extends('layouts.app')

@section('title', 'Página Principal')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Orçamentos Importados</h1>
        <a href="{{ route('upload.create') }}" class="btn btn-success">+ Novo Upload</a>
    </div>

    <form action="{{ route('documents.index') }}" method="GET" class="mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Busca</label>
                <input type="text" name="q" class="form-control" value="{{ $search }}"
                       placeholder="Nome, produto, serviço ou arquivo...">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">De</label>
                <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Até</label>
                <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-fill">Buscar</button>
            </div>
        </div>
        @if ($search !== '' || $dateFrom !== '' || $dateTo !== '')
            <div class="mt-2">
                <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary btn-sm">Limpar filtros</a>
                <a href="{{ route('documents.report', request()->query()) }}" class="btn btn-outline-dark btn-sm">
                    📄 Gerar Relatório PDF (deste filtro)
                </a>
            </div>
        @else
            <div class="mt-2">
                <a href="{{ route('documents.report') }}" class="btn btn-outline-dark btn-sm">
                    📄 Gerar Relatório PDF (todos os registros)
                </a>
            </div>
        @endif
    </form>

    @if (optional(auth()->user())->is_operator)
        <div class="alert alert-warning py-2 small">
            Como operador, suas alterações de Nome/Serviço passam por aprovação de um administrador antes de valerem.
        </div>
    @endif

    @if ($documents->isEmpty())
        <div class="alert alert-info">
            @if ($search !== '' || $dateFrom !== '' || $dateTo !== '')
                Nenhum orçamento encontrado para os filtros selecionados.
                <a href="{{ route('documents.index') }}">Limpar filtros</a>.
            @else
                Nenhum orçamento importado ainda.
                <a href="{{ route('upload.create') }}">Fazer upload de um PDF</a>.
            @endif
        </div>
    @else
        @if ($search !== '' || $dateFrom !== '' || $dateTo !== '')
            <p class="text-muted small">{{ $documents->total() }} resultado(s) encontrado(s) para os filtros selecionados.</p>
        @endif

        <div class="table-responsive bg-white rounded shadow-sm">
            <table class="table table-striped table-bordered mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Data de Aprovação</th>
                        <th>Nome</th>
                        <th>Produto</th>
                        <th>Serviço</th>
                        <th>Valor Orçado</th>
                        <th>Aprovação</th>
                        <th>Arquivo de origem</th>
                        @if (optional(auth()->user())->is_admin)
                            <th>Ações</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documents as $doc)
                        @php
                            $pendingNome = $doc->pendingEditFor('selb_name');
                            $pendingServico = $doc->pendingEditFor('service');
                            $podeEditar = optional(auth()->user())->canProposeDocumentEdits();
                        @endphp
                        <tr>
                            <td>{{ optional($doc->document_date)->format('d/m/Y') ?? '-' }}</td>
                            <td>
                                @if ($podeEditar)
                                    <input type="text" class="form-control form-control-sm doc-edit-field"
                                           data-document-id="{{ $doc->id }}" data-field="selb_name"
                                           value="{{ $doc->selb_name }}" placeholder="-">
                                    @if ($pendingNome)
                                        <div class="small text-warning mt-1">
                                            ⏳ Aguardando aprovação: "{{ $pendingNome->new_value }}"
                                        </div>
                                    @endif
                                @else
                                    {{ $doc->selb_name ?? '-' }}
                                @endif
                            </td>
                            <td>{{ $doc->product_name ?? '-' }}</td>
                            <td>
                                @if ($podeEditar)
                                    <input type="text" class="form-control form-control-sm doc-edit-field"
                                           data-document-id="{{ $doc->id }}" data-field="service"
                                           value="{{ $doc->service }}" placeholder="-">
                                    @if ($pendingServico)
                                        <div class="small text-warning mt-1">
                                            ⏳ Aguardando aprovação: "{{ $pendingServico->new_value }}"
                                        </div>
                                    @endif
                                @else
                                    {{ $doc->service ?? '-' }}
                                @endif
                            </td>
                            <td>
                                @if ($doc->value !== null)
                                    R$ {{ number_format($doc->value, 2, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if ($doc->approved === true)
                                    <span class="badge bg-success">Aprovado</span>
                                @elseif ($doc->approved === false)
                                    <span class="badge bg-danger">Reprovado</span>
                                @else
                                    <span class="badge bg-secondary">-</span>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $doc->original_filename ?? '-' }}</td>
                            @if (optional(auth()->user())->is_admin)
                                <td>
                                    <form action="{{ route('documents.destroy', $doc) }}" method="POST"
                                          onsubmit="return confirm('Tem certeza que deseja excluir este registro?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Excluir</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $documents->links() }}
        </div>
    @endif

    @if (optional(auth()->user())->canProposeDocumentEdits())
        <script>
            document.querySelectorAll('.doc-edit-field').forEach(function (field) {
                field.addEventListener('change', function () {
                    const documentId = field.dataset.documentId;
                    const fieldName = field.dataset.field;
                    const originalBorder = field.style.borderColor;

                    fetch('/documentos/' + documentId, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ [fieldName]: field.value })
                    })
                        .then(function (response) {
                            if (!response.ok) {
                                throw new Error('Falha ao salvar');
                            }
                            return response.json();
                        })
                        .then(function (data) {
                            if (data.status === 'pending') {
                                field.style.borderColor = '#d99a00';
                                // Recarrega para mostrar o aviso "Aguardando aprovação" embaixo do campo
                                setTimeout(function () { window.location.reload(); }, 500);
                            } else {
                                field.style.borderColor = '#28a745';
                                setTimeout(function () {
                                    field.style.borderColor = originalBorder;
                                }, 1200);
                            }
                        })
                        .catch(function () {
                            field.style.borderColor = '#dc3545';
                            alert('Não foi possível salvar essa alteração. Tente novamente.');
                        });
                });
            });
        </script>
    @endif
@endsection
