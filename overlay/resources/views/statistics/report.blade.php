<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Estatísticas</title>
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
        .chart-bar-fill.selb { background-color: #7fc27d; }
        .chart-value { display: inline-block; width: 90px; font-size: 10px; text-align: right; vertical-align: middle; }
        .valor { text-align: right; white-space: nowrap; }
        .footer { margin-top: 20px; font-size: 9px; color: #888; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    <h1>Relatório de Estatísticas de Reparos</h1>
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
        —
        Nome(s):
        @if (!empty($selbNames))
            {{ implode(', ', $selbNames) }}
        @else
            todos
        @endif
    </p>

    <div class="total-box">
        Total Gasto no filtro selecionado:
        <span class="value">R$ {{ number_format($grandTotal, 2, ',', '.') }}</span>
    </div>

    @if (empty($years))
        <p>Nenhum orçamento encontrado para os filtros selecionados.</p>
    @else
        @foreach ($years as $year => $data)
            @php
                $maxMonth = $data['months']->max() ?: 1;
                $maxSelb = $data['selbs']->max('total') ?: 1;
            @endphp

            <div class="year-header">Ano {{ $year }} — Total: R$ {{ number_format($data['total'], 2, ',', '.') }}</div>

            <h3>Gasto por mês</h3>
            @foreach ($data['months'] as $month => $total)
                <div class="chart-row">
                    <span class="chart-label">{{ $monthNames[$month] ?? $month }}</span>
                    <span class="chart-bar-bg">
                        <span class="chart-bar-fill" style="width: {{ max(2, round($total / $maxMonth * 100)) }}%;"></span>
                    </span>
                    <span class="chart-value">R$ {{ number_format($total, 2, ',', '.') }}</span>
                </div>
            @endforeach

            <h3>Gasto por Nome</h3>
            @foreach ($data['selbs'] as $selbName => $selb)
                <div class="chart-row">
                    <span class="chart-label">{{ $selbName }}</span>
                    <span class="chart-bar-bg">
                        <span class="chart-bar-fill selb" style="width: {{ max(2, round($selb['total'] / $maxSelb * 100)) }}%;"></span>
                    </span>
                    <span class="chart-value">R$ {{ number_format($selb['total'], 2, ',', '.') }}</span>
                </div>
            @endforeach

            <table>
                <thead>
                    <tr><th>Item danificado/reparado</th><th>Qtd.</th><th class="valor">Total Gasto</th></tr>
                </thead>
                <tbody>
                    @foreach ($data['items'] as $itemName => $item)
                        <tr>
                            <td>{{ $itemName }}</td>
                            <td>{{ $item['quantidade'] }}</td>
                            <td class="valor">R$ {{ number_format($item['total'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @endif

    <div class="page-break"></div>

    <h2>Detalhes Técnicos dos Orçamentos no Filtro</h2>
    <table>
        <thead>
            <tr>
                <th>Data</th>
                <th>Nome</th>
                <th>Produto</th>
                <th>Serviço</th>
                <th class="valor">Valor</th>
                <th>Aprovação</th>
                <th>Arquivo</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($documents as $doc)
                <tr>
                    <td>{{ optional($doc->document_date)->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $doc->selb_name ?? '-' }}</td>
                    <td>{{ $doc->product_name ?? '-' }}</td>
                    <td>{{ $doc->service ?? '-' }}</td>
                    <td class="valor">
                        @if ($doc->value !== null)
                            R$ {{ number_format($doc->value, 2, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if ($doc->approved === true)
                            Aprovado
                        @elseif ($doc->approved === false)
                            Reprovado
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $doc->original_filename ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Nenhum orçamento encontrado para os filtros selecionados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">CIT - Centro de Inovações e Tecnologia</p>
</body>
</html>
