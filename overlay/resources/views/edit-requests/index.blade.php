@extends('layouts.app')

@section('title', 'Aprovações')

@section('content')
    <h1 class="h3 mb-4">Aprovações Pendentes</h1>

    @if ($requests->isEmpty())
        <div class="alert alert-info">
            Nenhuma edição aguardando aprovação no momento.
        </div>
    @else
        <div class="table-responsive bg-white rounded shadow-sm">
            <table class="table table-striped table-bordered mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Solicitado em</th>
                        <th>Solicitado por</th>
                        <th>Orçamento</th>
                        <th>Campo</th>
                        <th>Valor Atual</th>
                        <th>Valor Proposto</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $req)
                        <tr>
                            <td class="small">{{ $req->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ optional($req->requestedBy)->name ?? '-' }}</td>
                            <td class="small">
                                {{ $req->document->product_name ?? '(orçamento removido)' }}
                                <div class="text-muted">{{ $req->document->original_filename ?? '' }}</div>
                            </td>
                            <td>{{ \App\Models\DocumentEditRequest::fieldLabel($req->field) }}</td>
                            <td>{{ $req->old_value ?: '-' }}</td>
                            <td class="fw-bold">{{ $req->new_value ?: '-' }}</td>
                            <td class="d-flex gap-2">
                                <form action="{{ route('edit-requests.approve', $req) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">Aprovar</button>
                                </form>
                                <form action="{{ route('edit-requests.reject', $req) }}" method="POST"
                                      onsubmit="return confirm('Rejeitar esta alteração?');">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Rejeitar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
