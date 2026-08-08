@extends('layouts.app')

@section('title', 'Descarte de Máquinas')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="h3 mb-0">Descarte de Máquinas</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('disposal.report') }}" class="btn btn-outline-dark">📄 Gerar Relatório</a>
            <a href="{{ route('disposal.create') }}" class="btn btn-success">+ Nova Ordem de Descarte</a>
        </div>
    </div>

    @if ($grouped->isEmpty())
        <div class="alert alert-info">Nenhuma máquina cadastrada para descarte ainda.</div>
    @else
        @foreach ($grouped as $orderNumber => $machines)
            <div class="card bg-white shadow-sm mb-4">
                <div class="card-header d-flex justify-content-between align-items-center bg-dark text-white flex-wrap gap-1">
                    <span class="fw-bold">Ordem {{ $orderNumber }}</span>
                    <span>
                        {{ $machines->count() }} máquina(s) —
                        {{ optional($machines->first()->disposal_date)->format('d/m/Y') }}
                    </span>
                    <a href="{{ route('disposal.report.order', $orderNumber) }}" class="btn btn-sm btn-outline-light">
                        📄 Relatório desta ordem
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Máquina</th>
                                <th>Motivo</th>
                                <th>Valor</th>
                                <th>Cadastrado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($machines as $machine)
                                <tr>
                                    <td>{{ $machine->name }}</td>
                                    <td>{{ $machine->reason ?? '-' }}</td>
                                    <td>
                                        @if ($machine->value !== null)
                                            R$ {{ number_format($machine->value, 2, ',', '.') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-muted small">{{ optional($machine->creator)->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    @endif
@endsection
