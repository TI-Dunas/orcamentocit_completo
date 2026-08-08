@extends('layouts.app')

@section('title', 'Estatísticas')

@section('content')
    <h1 class="h3 mb-4">Estatísticas de Reparos</h1>

    <form action="{{ route('statistics.index') }}" method="GET" class="bg-white p-3 rounded shadow-sm mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">De</label>
                <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Até</label>
                <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">
                    Nome <span class="text-muted">(pode selecionar mais de um)</span>
                </label>
                <select name="selb_names[]" class="form-select" multiple size="3">
                    @foreach ($availableNames as $name)
                        <option value="{{ $name }}" {{ in_array($name, $selbNames, true) ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-fill">Filtrar</button>
            </div>
        </div>
        @if ($dateFrom !== '' || $dateTo !== '' || !empty($selbNames))
            <div class="mt-2 d-flex gap-2">
                <a href="{{ route('statistics.index') }}" class="btn btn-outline-secondary btn-sm">Limpar filtros</a>
                <a href="{{ route('statistics.report', request()->query()) }}" class="btn btn-outline-dark btn-sm">
                    📄 Gerar Relatório PDF (deste filtro)
                </a>
            </div>
        @else
            <div class="mt-2">
                <a href="{{ route('statistics.report') }}" class="btn btn-outline-dark btn-sm">
                    📄 Gerar Relatório PDF (todos os registros)
                </a>
            </div>
        @endif
    </form>

    <div class="card bg-white shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h6 text-muted mb-1">
                @if ($dateFrom !== '' || $dateTo !== '' || !empty($selbNames))
                    Total Gasto (filtro atual)
                @else
                    Total Geral Gasto (todos os anos)
                @endif
            </h2>
            <p class="display-6 fw-bold text-success mb-0">
                R$ {{ number_format($grandTotal, 2, ',', '.') }}
            </p>
        </div>
    </div>

    @if (empty($years))
        <div class="alert alert-info">
            @if ($dateFrom !== '' || $dateTo !== '' || !empty($selbNames))
                Nenhum orçamento encontrado para os filtros selecionados.
                <a href="{{ route('statistics.index') }}">Limpar filtros</a>.
            @else
                Nenhum dado com valor e data de aprovação disponível ainda para gerar estatísticas.
            @endif
        </div>
    @else
        @foreach ($years as $year => $data)
            <div class="card bg-white shadow-sm mb-4">
                <div class="card-header d-flex justify-content-between align-items-center bg-dark text-white">
                    <span class="fw-bold">Ano {{ $year }}</span>
                    <span>Total do ano: R$ {{ number_format($data['total'], 2, ',', '.') }}</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <h3 class="h6">Gasto por mês</h3>
                            <canvas id="chart-month-{{ $year }}" height="220"></canvas>
                        </div>
                        <div class="col-md-6 mb-4">
                            <h3 class="h6">Gasto por Nome</h3>
                            <canvas id="chart-selb-{{ $year }}" height="220"></canvas>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-4">
                            <h3 class="h6">Gasto por mês</h3>
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr><th>Mês</th><th>Total Gasto</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($data['months'] as $month => $total)
                                        <tr>
                                            <td>{{ $monthNames[$month] ?? $month }}</td>
                                            <td>R$ {{ number_format($total, 2, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="col-md-4">
                            <h3 class="h6">Gasto por item danificado / reparado</h3>
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr><th>Item</th><th>Qtd.</th><th>Total Gasto</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($data['items'] as $itemName => $item)
                                        <tr>
                                            <td>{{ $itemName }}</td>
                                            <td>{{ $item['quantidade'] }}</td>
                                            <td>R$ {{ number_format($item['total'], 2, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="col-md-4">
                            <h3 class="h6">Gasto por Nome</h3>
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr><th>Nome</th><th>Qtd.</th><th>Total Gasto</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($data['selbs'] as $selbName => $selb)
                                        <tr>
                                            <td>{{ $selbName }}</td>
                                            <td>{{ $selb['quantidade'] }}</td>
                                            <td>R$ {{ number_format($selb['total'], 2, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        @foreach ($years as $year => $data)
            new Chart(document.getElementById('chart-month-{{ $year }}'), {
                type: 'bar',
                data: {
                    labels: [
                        @foreach ($data['months'] as $month => $total)
                            '{{ $monthNames[$month] ?? $month }}',
                        @endforeach
                    ],
                    datasets: [{
                        label: 'Gasto em {{ $year }} (R$)',
                        data: [
                            @foreach ($data['months'] as $month => $total)
                                {{ $total }},
                            @endforeach
                        ],
                        backgroundColor: '#0d3b26'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });

            new Chart(document.getElementById('chart-selb-{{ $year }}'), {
                type: 'bar',
                data: {
                    labels: [
                        @foreach ($data['selbs'] as $selbName => $selb)
                            @json($selbName),
                        @endforeach
                    ],
                    datasets: [{
                        label: 'Gasto por Nome em {{ $year }} (R$)',
                        data: [
                            @foreach ($data['selbs'] as $selbName => $selb)
                                {{ $selb['total'] }},
                            @endforeach
                        ],
                        backgroundColor: '#7fc27d'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        @endforeach
    </script>
@endsection
