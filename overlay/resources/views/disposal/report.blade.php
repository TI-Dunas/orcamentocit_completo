<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Descarte</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .subtitle { color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background-color: #0d3b26; color: #fff; }
        tr:nth-child(even) { background-color: #f4f6f5; }
        .order-number { font-weight: bold; }
        .footer { margin-top: 30px; font-size: 10px; color: #888; }
    </style>
</head>
<body>
    <h1>Relatório de Máquinas para Descarte</h1>
    <p class="subtitle">Gerado em {{ now()->format('d/m/Y H:i') }} — Total de registros: {{ $machines->count() }}</p>

    <table>
        <thead>
            <tr>
                <th>Ordem</th>
                <th>Máquina</th>
                <th>Motivo</th>
                <th>Valor</th>
                <th>Data do Descarte</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($machines as $machine)
                <tr>
                    <td class="order-number">{{ $machine->order_number }}</td>
                    <td>{{ $machine->name }}</td>
                    <td>{{ $machine->reason ?? '-' }}</td>
                    <td>
                        @if ($machine->value !== null)
                            R$ {{ number_format($machine->value, 2, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ optional($machine->disposal_date)->format('d/m/Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="footer">CIT - Centro de Inovações e Tecnologia</p>
</body>
</html>
