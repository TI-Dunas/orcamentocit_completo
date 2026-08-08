<?php

namespace App\Http\Controllers;

use App\Models\DisposalMachine;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DisposalController extends Controller
{
    public function index()
    {
        $machines = DisposalMachine::orderBy('disposal_date', 'desc')
            ->orderBy('order_number', 'desc')
            ->get();

        $grouped = $machines->groupBy('order_number');

        return view('disposal.index', compact('grouped'));
    }

    public function create()
    {
        return view('disposal.create');
    }

    /**
     * Cadastra uma ou mais máquinas de uma vez, todas sob a mesma ordem
     * de descarte (mesmo order_number) e mesma data de descarte.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'disposal_date' => ['required', 'date'],
            'technician_name' => ['nullable', 'string', 'max:255'],
            'disposal_company' => ['nullable', 'string', 'max:255'],
            'machines' => ['required', 'array', 'min:1'],
            'machines.*.name' => ['required', 'string', 'max:255'],
            'machines.*.description' => ['nullable', 'string'],
            'machines.*.reason' => ['nullable', 'string'],
            'machines.*.value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $nextNumber = (int) DisposalMachine::max('id') + 1;
        $orderNumber = 'DESC-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        foreach ($data['machines'] as $machine) {
            DisposalMachine::create([
                'order_number' => $orderNumber,
                'name' => $machine['name'],
                'description' => $machine['description'] ?? null,
                'reason' => $machine['reason'] ?? null,
                'value' => $machine['value'] ?? null,
                'disposal_date' => $data['disposal_date'],
                'technician_name' => $data['technician_name'] ?? null,
                'disposal_company' => $data['disposal_company'] ?? null,
                'created_by' => Auth::id(),
            ]);
        }

        $count = count($data['machines']);

        return redirect()
            ->route('disposal.index')
            ->with('status', "{$count} máquina(s) cadastrada(s) com sucesso na ordem {$orderNumber}.");
    }

    /**
     * Gera um relatório em PDF com todos os cadastros de descarte.
     */
    public function report()
    {
        $machines = DisposalMachine::orderBy('disposal_date')->get();

        $pdf = Pdf::loadView('disposal.report', compact('machines'));

        return $pdf->download('relatorio-descarte-' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Gera um relatório em PDF apenas das máquinas de uma ordem de descarte
     * específica, com o valor total e espaço para assinatura do técnico
     * responsável pelo descarte e da empresa que efetua o descarte.
     */
    public function reportByOrder(string $orderNumber)
    {
        $machines = DisposalMachine::where('order_number', $orderNumber)
            ->orderBy('id')
            ->get();

        abort_if($machines->isEmpty(), 404, 'Ordem de descarte não encontrada.');

        $totalValue = $machines->sum('value');
        $first = $machines->first();

        $pdf = Pdf::loadView('disposal.report-order', [
            'machines' => $machines,
            'orderNumber' => $orderNumber,
            'disposalDate' => $first->disposal_date,
            'technicianName' => $first->technician_name,
            'disposalCompany' => $first->disposal_company,
            'totalValue' => $totalValue,
        ]);

        return $pdf->download('relatorio-descarte-' . $orderNumber . '.pdf');
    }
}
