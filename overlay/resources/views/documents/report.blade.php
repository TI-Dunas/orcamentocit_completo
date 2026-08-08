<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Orçamentos</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .subtitle { color: #666; margin-bottom: 4px; }
        .filters { color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background-color: #0d3b26; color: #fff; }
        tr:nth-child(even) { background-color: #f4f6f5; }
        .valor { text-align: right; white-space: nowrap; }
        .total-row td { font-weight: bold; background-color: #e9ecef; }
        .footer { margin-top: 30px; font-size: 10px; color: #888; }
    </style>
</head>
<body>
    <h1>Relatório de Orçamentos</h1>
    <p class="subtitle">Gerado em {{ now()->format('d/m/Y H:i') }} — Total de registros: {{ $documents->count() }}</p>

    <p class="filters">
        Período:
        @if ($dateFrom !== '' || $dateTo !== '')
            {{ $dateFrom !== '' ? \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') : 'início' }}
            até
            {{ $dateTo !== '' ? \Carbon\Carbon::parse($dateTo)->format('d/m/Y') : 'hoje' }}
        @else
            todos os registros
        @endif
        @if ($search !== '')
            — Busca: "{{ $search }}"
        @endif
    </p>

    <table>
        <thead>
            <tr>
                <th>Data de Aprovação</th>
                <th>Nome</th>
                <th>Produto</th>
                <th>Serviço</th>
                <th class="valor">Valor Orçado</th>
                <th>Aprovação</th>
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
                </tr>
            @empty
                <tr>
                    <td colspan="6">Nenhum orçamento encontrado para os filtros selecionados.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($documents->isNotEmpty())
            <tfoot>
                <tr class="total-row">
                    <td colspan="4">Total</td>
                    <td class="valor">R$ {{ number_format($totalValue, 2, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>

    <p class="footer">CIT - Centro de Inovações e Tecnologia</p>
</body>
</html>
