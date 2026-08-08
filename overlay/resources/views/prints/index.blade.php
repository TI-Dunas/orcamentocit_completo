@extends('layouts.app')

@section('title', 'Impressões')

@section('content')
    <h1 class="h3 mb-4">Acompanhamento de Impressões</h1>

    <form action="{{ route('prints.index') }}" method="GET" class="bg-white p-3 rounded shadow-sm mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">De</label>
                <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Até</label>
                <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Usuário</label>
                <select name="user_name" class="form-select">
                    <option value="">Todos os usuários</option>
                    @foreach ($availableUsers as $user)
                        <option value="{{ $user }}" {{ $userName === $user ? 'selected' : '' }}>{{ $user }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Impressora</label>
                <select name="printer_name" class="form-select">
                    <option value="">Todas as impressoras</option>
                    @foreach ($availablePrinters as $printer)
                        <option value="{{ $printer }}" {{ $printerName === $printer ? 'selected' : '' }}>{{ $printer }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100">Filtrar</button>
            </div>
        </div>
        @if ($dateFrom !== '' || $dateTo !== '' || $userName !== '' || $printerName !== '')
            <div class="mt-2 d-flex gap-2">
                <a href="{{ route('prints.index') }}" class="btn btn-outline-secondary btn-sm">Limpar filtros</a>
                <a href="{{ route('prints.report', request()->query()) }}" class="btn btn-outline-dark btn-sm">
                    📄 Gerar Relatório PDF (deste filtro)
                </a>
            </div>
        @else
            <div class="mt-2">
                <a href="{{ route('prints.report') }}" class="btn btn-outline-dark btn-sm">
                    📄 Gerar Relatório PDF (todos os registros)
                </a>
            </div>
        @endif
    </form>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-white shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6 text-muted mb-1">Total de Páginas Impressas</h2>
                    <p class="display-6 fw-bold text-success mb-0">{{ number_format($totalPaginas, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-white shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6 text-muted mb-1">Total de Trabalhos de Impressão</h2>
                    <p class="display-6 fw-bold text-dark mb-0">{{ number_format($totalTrabalhos, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-white shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6 text-muted mb-1">Valor Total Estimado</h2>
                    <p class="display-6 fw-bold text-primary mb-0">
                        R$ {{ number_format($totalValor, 2, ',', '.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card bg-white shadow-sm mb-4">
        <div class="card-header bg-dark text-white">
            💲 Valor por Página (por impressora)
        </div>
        <div class="card-body">
            <p class="text-muted small">
                Cadastre aqui o valor por página de cada impressora. O sistema usa esse valor
                para calcular automaticamente o total gasto com impressão nas estatísticas
                abaixo. Se deixar "Valor cor" em branco, o valor "Mono/Padrão" é usado para
                todas as páginas dessa impressora.
            </p>

            @if (empty($availablePrinters))
                <p class="text-muted">Nenhuma impressora com registros ainda.</p>
            @else
                <form action="{{ route('prints.update-costs') }}" method="POST">
                    @csrf
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Impressora</th>
                                <th style="width: 200px;">Valor por Página Mono/Padrão (R$)</th>
                                <th style="width: 200px;">Valor por Página Cor (R$)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($availablePrinters as $printer)
                                @php $cost = $printerCosts->get($printer); @endphp
                                <tr>
                                    <td>{{ $printer }}</td>
                                    <td>
                                        <input type="number" step="0.0001" min="0" class="form-control form-control-sm"
                                               name="costs[{{ $printer }}][cost_per_page]"
                                               value="{{ old("costs.$printer.cost_per_page", $cost->cost_per_page ?? '0') }}">
                                    </td>
                                    <td>
                                        <input type="number" step="0.0001" min="0" class="form-control form-control-sm"
                                               name="costs[{{ $printer }}][cost_per_page_color]"
                                               value="{{ old("costs.$printer.cost_per_page_color", $cost->cost_per_page_color ?? '') }}"
                                               placeholder="(mesmo valor mono)">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <button type="submit" class="btn btn-success">Salvar Valores</button>
                </form>
            @endif
        </div>
    </div>

    @if (empty($years))
        <div class="alert alert-info">
            @if ($dateFrom !== '' || $dateTo !== '' || $userName !== '' || $printerName !== '')
                Nenhuma impressão encontrada para os filtros selecionados.
                <a href="{{ route('prints.index') }}">Limpar filtros</a>.
            @else
                Nenhuma impressão registrada ainda. Confira se o script do servidor Windows já está
                configurado e enviando os dados (veja a documentação de implantação).
            @endif
        </div>
    @else
        @foreach ($years as $year => $data)
            <div class="card bg-white shadow-sm mb-4">
                <div class="card-header d-flex justify-content-between align-items-center bg-dark text-white">
                    <span class="fw-bold">Ano {{ $year }}</span>
                    <span>
                        Total do ano: {{ number_format($data['paginas'], 0, ',', '.') }} páginas
                        — R$ {{ number_format($data['valor'], 2, ',', '.') }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <h3 class="h6">Páginas por mês</h3>
                            <canvas id="chart-month-{{ $year }}" height="220"></canvas>
                        </div>
                        <div class="col-md-6 mb-4">
                            <h3 class="h6">Páginas por Impressora</h3>
                            <canvas id="chart-printer-{{ $year }}" height="220"></canvas>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <h3 class="h6">Por Usuário</h3>
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr><th>Usuário</th><th>Trabalhos</th><th>Páginas</th><th>Valor</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($data['users'] as $user => $info)
                                        <tr>
                                            <td>{{ $user }}</td>
                                            <td>{{ $info['trabalhos'] }}</td>
                                            <td>{{ number_format($info['paginas'], 0, ',', '.') }}</td>
                                            <td>R$ {{ number_format($info['valor'], 2, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="col-md-6">
                            <h3 class="h6">Por Impressora</h3>
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr><th>Impressora</th><th>Trabalhos</th><th>Páginas</th><th>Valor</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($data['printers'] as $printer => $info)
                                        <tr>
                                            <td>{{ $printer }}</td>
                                            <td>{{ $info['trabalhos'] }}</td>
                                            <td>{{ number_format($info['paginas'], 0, ',', '.') }}</td>
                                            <td>R$ {{ number_format($info['valor'], 2, ',', '.') }}</td>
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
                        label: 'Páginas em {{ $year }}',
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

            new Chart(document.getElementById('chart-printer-{{ $year }}'), {
                type: 'bar',
                data: {
                    labels: [
                        @foreach ($data['printers'] as $printer => $info)
                            @json($printer),
                        @endforeach
                    ],
                    datasets: [{
                        label: 'Páginas por Impressora em {{ $year }}',
                        data: [
                            @foreach ($data['printers'] as $printer => $info)
                                {{ $info['paginas'] }},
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
