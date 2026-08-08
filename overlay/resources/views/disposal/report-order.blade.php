<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Descarte - {{ $orderNumber }}</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .subtitle { color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background-color: #0d3b26; color: #fff; }
        tr:nth-child(even) { background-color: #f4f6f5; }
        .valor { text-align: right; white-space: nowrap; }
        .total-row td { font-weight: bold; background-color: #e9ecef; }
        .signatures { margin-top: 70px; width: 100%; }
        .signatures td { border: none; padding: 0; vertical-align: top; }
        .sign-line {
            border-top: 1px solid #222;
            width: 90%;
            margin-top: 45px;
            padding-top: 6px;
        }
        .sign-label { font-weight: bold; }
        .sign-name { color: #444; }
        .footer { margin-top: 30px; font-size: 10px; color: #888; }
    </style>
</head>
<body>
    <h1>Relatório de Descarte</h1>
    <p class="subtitle">
        Ordem <strong>{{ $orderNumber }}</strong> —
        Data do Descarte: {{ optional($disposalDate)->format('d/m/Y') ?? '-' }} —
        Gerado em {{ now()->format('d/m/Y H:i') }}
    </p>

    <table>
        <thead>
            <tr>
                <th>Máquina</th>
                <th>Descrição</th>
                <th>Motivo</th>
                <th class="valor">Valor</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($machines as $machine)
                <tr>
                    <td>{{ $machine->name }}</td>
                    <td>{{ $machine->description ?? '-' }}</td>
                    <td>{{ $machine->reason ?? '-' }}</td>
                    <td class="valor">
                        @if ($machine->value !== null)
                            R$ {{ number_format($machine->value, 2, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="3">Total</td>
                <td class="valor">R$ {{ number_format($totalValue, 2, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="signatures">
        <tr>
            <td width="50%">
                <div class="sign-line">
                    <div class="sign-label">Técnico Responsável pelo Descarte</div>
                    <div class="sign-name">{{ $technicianName ?? '' }}</div>
                </div>
            </td>
            <td width="50%">
                <div class="sign-line">
                    <div class="sign-label">Empresa Responsável pelo Descarte</div>
                    <div class="sign-name">{{ $disposalCompany ?? '' }}</div>
                </div>
            </td>
        </tr>
    </table>

    <p class="footer">CIT - Centro de Inovações e Tecnologia</p>
</body>
</html>
