<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Impressões</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #222; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 14px; margin: 18px 0 4px; }
        h3 { font-size: 12px; margin: 12px 0 4px; }
        .subtitle { color: #666; margin-bottom: 4px; }
        .filters { color: #666; margin-bottom: 16px; }
        .total-box {
            background-color: #e9ecef;
            border-radius: 4px;
            padding: 10px 14px;
            margin-bottom: 16px;
            display: inline-block;
            margin-right: 10px;
        }
        .total-box .value { font-size: 20px; font-weight: bold; color: #0d3b26; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
        th { background-color: #0d3b26; color: #fff; }
        tr:nth-child(even) { background-color: #f4f6f5; }
        .year-header {
            background-color: #1c1f2a;
            color: #fff;
            padding: 6px 10px;
            font-weight: bold;
            margin-top: 20px;
        }
        .chart-row { width: 100%; margin-bottom: 4px; }
        .chart-label { display: inline-block; width: 140px; font-size: 10px; vertical-align: middle; }
        .chart-bar-bg {
            display: inline-block;
            width: 300px;
            background-color: #eee;
            vertical-align: middle;
            border-radius: 2px;
        }
        .chart-bar-fill {
            display: block;
            height: 12px;
            background-color: #0d3b26;
            border-radius: 2px;
        }
        .chart-bar-fill.printer { background-color: #7fc27d; }
        .chart-value { display: inline-block; width: 90px; font-size: 10px; text-align: right; vertical-align: middle; }
        .footer { margin-top: 20px; font-size: 9px; color: #888; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    <h1>Relatório de Impressões</h1>
    <p class="subtitle">Gerado em {{ now()->format('d/m/Y H:i') }}</p>

    <p class="filters">
        Período:
        @if ($dateFrom !== '' || $dateTo !== '')
            {{ $dateFrom !== '' ? \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') : 'início' }}
            até
            {{ $dateTo !== '' ? \Carbon\Carbon::parse($dateTo)->format('d/m/Y') : 'hoje' }}
        @else
            todos os registros
        @endif
        — Usuário: {{ $userName !== '' ? $userName : 'todos' }}
        — Impressora: {{ $printerName !== '' ? $printerName : 'todas' }}
    </p>

    <div class="total-box">
        Total de Páginas:
        <span class="value">{{ number_format($totalPaginas, 0, ',', '.') }}</span>
    </div>
    <div class="total-box">
        Total de Trabalhos:
        <span class="value">{{ number_format($totalTrabalhos, 0, ',', '.') }}</span>
    </div>
    <div class="total-box">
        Valor Total Estimado:
        <span class="value">R$ {{ number_format($totalValor, 2, ',', '.') }}</span>
    </div>

    @if (empty($years))
        <p>Nenhuma impressão encontrada para os filtros selecionados.</p>
    @else
        @foreach ($years as $year => $data)
            @php
                $maxMonth = $data['months']->max() ?: 1;
                $maxPrinter = $data['printers']->max('paginas') ?: 1;
            @endphp

            <div class="year-header">Ano {{ $year }} — Total: {{ number_format($data['paginas'], 0, ',', '.') }} páginas</div>

            <h3>Páginas por mês</h3>
            @foreach ($data['months'] as $month => $total)
                <div class="chart-row">
                    <span class="chart-label">{{ $monthNames[$month] ?? $month }}</span>
                    <span class="chart-bar-bg">
                        <span class="chart-bar-fill" style="width: {{ max(2, round($total / $maxMonth * 100)) }}%;"></span>
                    </span>
                    <span class="chart-value">{{ number_format($total, 0, ',', '.') }}</span>
                </div>
            @endforeach

            <h3>Páginas por Impressora</h3>
            @foreach ($data['printers'] as $printer => $info)
                <div class="chart-row">
                    <span class="chart-label">{{ $printer }}</span>
                    <span class="chart-bar-bg">
                        <span class="chart-bar-fill printer" style="width: {{ max(2, round($info['paginas'] / $maxPrinter * 100)) }}%;"></span>
                    </span>
                    <span class="chart-value">{{ number_format($info['paginas'], 0, ',', '.') }}</span>
                </div>
            @endforeach

            <table>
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
        @endforeach
    @endif

    <div class="page-break"></div>

    <h2>Detalhes dos Trabalhos de Impressão no Filtro</h2>
    <table>
        <thead>
            <tr>
                <th>Data/Hora</th>
                <th>Usuário</th>
                <th>Impressora</th>
                <th>Documento</th>
                <th>Páginas</th>
                <th>Cópias</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($jobs as $job)
                <tr>
                    <td>{{ optional($job->printed_at)->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $job->user_name ?? '-' }}</td>
                    <td>{{ $job->printer_name }}</td>
                    <td>{{ $job->document_name ?? '-' }}</td>
                    <td>{{ $job->pages }}</td>
                    <td>{{ $job->copies }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Nenhuma impressão encontrada para os filtros selecionados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">CIT - Centro de Inovações e Tecnologia</p>
</body>
</html>
