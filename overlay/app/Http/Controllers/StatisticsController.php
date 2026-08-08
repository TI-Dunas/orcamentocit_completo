<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    private const MONTH_NAMES = [
        '01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março', '04' => 'Abril',
        '05' => 'Maio', '06' => 'Junho', '07' => 'Julho', '08' => 'Agosto',
        '09' => 'Setembro', '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro',
    ];

    /**
     * Monta a página de estatísticas: total gasto por ano, detalhado por mês
     * e por item (produto/serviço danificado/reparado), sempre somando os
     * novos orçamentos aprovados que forem adicionados. Aceita um período
     * (?date_from=...&date_to=...) e um ou mais Nomes (?selb_names[]=...)
     * para filtrar.
     */
    public function index(Request $request)
    {
        $filters = $this->resolveFilters($request);
        $availableNames = $this->availableNames();
        $data = $this->buildStatistics($filters);

        return view('statistics.index', array_merge($data, $filters, ['availableNames' => $availableNames]));
    }

    /**
     * Gera um relatório em PDF com as mesmas estatísticas (e mesmo filtro)
     * exibidas na página, incluindo gráficos (em barras, feitos com HTML/CSS
     * já que o PDF não roda JavaScript) e uma tabela com os detalhes
     * técnicos de cada orçamento do período filtrado.
     */
    public function report(Request $request)
    {
        $filters = $this->resolveFilters($request);
        $data = $this->buildStatistics($filters);

        $pdf = Pdf::loadView('statistics.report', array_merge($data, $filters));

        return $pdf->download('relatorio-estatisticas-' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Lê os filtros da URL: período (date_from/date_to) e uma lista de
     * Nomes (selb_names[]). Compartilhado entre a página e o relatório.
     */
    private function resolveFilters(Request $request): array
    {
        return [
            'dateFrom' => $request->query('date_from', ''),
            'dateTo' => $request->query('date_to', ''),
            'selbNames' => array_values(array_filter((array) $request->query('selb_names', []))),
        ];
    }

    /**
     * Lista de Nomes distintos já cadastrados, para popular o filtro.
     */
    private function availableNames()
    {
        return Document::whereNotNull('selb_name')
            ->where('selb_name', '!=', '')
            ->distinct()
            ->orderBy('selb_name')
            ->pluck('selb_name');
    }

    /**
     * Aplica os filtros e monta a estrutura de estatísticas (totais por ano,
     * por mês, por item e por Nome), além da lista "achatada" de documentos
     * do período filtrado (usada nos detalhes técnicos do relatório em PDF).
     */
    private function buildStatistics(array $filters): array
    {
        ['dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'selbNames' => $selbNames] = $filters;

        $documents = Document::whereNotNull('document_date')
            ->whereNotNull('value')
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('document_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('document_date', '<=', $dateTo))
            ->when(!empty($selbNames), fn ($query) => $query->whereIn('selb_name', $selbNames))
            ->orderBy('document_date', 'desc')
            ->get();

        $grouped = $documents->groupBy(fn ($doc) => $doc->document_date->format('Y'));

        $years = [];

        foreach ($grouped->sortKeysDesc() as $year => $docsOfYear) {
            $months = $docsOfYear
                ->groupBy(fn ($doc) => $doc->document_date->format('m'))
                ->map(fn ($docsOfMonth) => (float) $docsOfMonth->sum('value'))
                ->sortKeysDesc();

            $items = $docsOfYear
                ->groupBy(fn ($doc) => $doc->product_name ?: 'Não identificado')
                ->map(fn ($group) => [
                    'quantidade' => $group->count(),
                    'total' => (float) $group->sum('value'),
                ])
                ->sortByDesc('total');

            $selbs = $docsOfYear
                ->groupBy(fn ($doc) => $doc->selb_name ?: 'Não informado')
                ->map(fn ($group) => [
                    'quantidade' => $group->count(),
                    'total' => (float) $group->sum('value'),
                ])
                ->sortByDesc('total');

            $years[$year] = [
                'total' => (float) $docsOfYear->sum('value'),
                'months' => $months,
                'items' => $items,
                'selbs' => $selbs,
            ];
        }

        return [
            'years' => $years,
            'grandTotal' => (float) $documents->sum('value'),
            'monthNames' => self::MONTH_NAMES,
            'documents' => $documents,
        ];
    }
}
