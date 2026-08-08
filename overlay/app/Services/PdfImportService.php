<?php

namespace App\Services;

use App\Models\Document;
use App\Models\NameSearchKey;
use Carbon\Carbon;
use Smalot\PdfParser\Parser;

class PdfImportService
{
    /**
     * Importa um arquivo PDF e cria os registros de Document correspondentes.
     * Retorna a quantidade de registros criados.
     *
     * Estratégia de extração (heurística, ajuste conforme o layout real dos
     * seus PDFs — veja o README para orientações de customização):
     *
     * 1. Tenta localizar linhas no formato "Nome do produto/serviço ... R$ 123,45"
     *    (comum em tabelas de orçamento linearizadas como texto).
     * 2. Se nenhuma linha nesse formato for encontrada, tenta extrair por
     *    rótulos conhecidos (Produto:, Serviço:, Valor:, Data:).
     * 3. Em ambos os casos, tenta identificar a data e o status de aprovação
     *    do orçamento (procurando por "aprovado" / "reprovado" / "data de
     *    aprovação" em qualquer parte do texto).
     *
     * @param string|null $extraSearchText Texto adicional (ex: assunto/corpo
     *        do e-mail) onde as Chaves de Busca do Nome também são
     *        procuradas, além do texto do próprio PDF. Não é usado no
     *        upload manual, apenas na importação por e-mail.
     */
    public function importFromPath(string $filePath, ?string $originalFilename = null, ?string $selbName = null, ?string $extraSearchText = null): int
    {
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        $text = $pdf->getText();

        $approval = $this->extractApproval($text);
        $documentDate = $approval['date'] ?? $this->extractFirstDate($text);

        // Se houver Chaves de Busca do Nome cadastradas em Config. E-mail,
        // procura cada uma delas (na ordem em que foram cadastradas) no
        // e-mail (assunto/corpo, quando disponível) e no texto do PDF. A
        // primeira chave encontrada tem prioridade sobre o nome do
        // remetente/upload. Se nenhuma chave for encontrada, ou nenhuma
        // estiver cadastrada, mantém o comportamento antigo.
        $combinedText = trim(($extraSearchText ?? '') . "\n" . $text);
        $resolvedSelbName = $this->resolveSelbNameByKeys($combinedText) ?? $selbName;

        // Procura o número da OS (Ordem de Serviço) ou do Orçamento em
        // qualquer parte do texto do PDF (ex: "OS Nº 12345", "Ordem de
        // Serviço: 12345", "Orçamento Nº 4590", "#Ordem: 233"). Quando
        // encontrado, esse número é usado para preencher a coluna Serviço.
        $serviceNumber = $this->extractServiceNumber($text);

        // Alguns sistemas de laudo técnico/OS (ex: "InforOS") têm um layout
        // bem diferente do orçamento tabular comum: não usam "R$" antes do
        // valor, não têm rótulos "Produto:"/"Valor:", e o valor orçado fica
        // embutido no texto livre do "Laudo Técnico". Tenta esse formato
        // primeiro; se não for reconhecido, cai para as estratégias antigas.
        $created = $this->importInforOSFormat($text, $documentDate, $approval['approved'], $originalFilename, $resolvedSelbName, $serviceNumber);

        if ($created === 0) {
            $created = $this->importTabularRows($text, $documentDate, $approval['approved'], $originalFilename, $resolvedSelbName, $serviceNumber);
        }

        if ($created === 0) {
            $created = $this->importLabeledFallback($text, $documentDate, $approval['approved'], $originalFilename, $resolvedSelbName, $serviceNumber);
        }

        return $created;
    }

    /**
     * Reconhece o layout de laudo técnico/OS usado por sistemas como o
     * "InforOS" (identificado pela presença de uma seção "Laudo Técnico"):
     * o valor orçado aparece dentro do texto livre do laudo (ex: "... MÃO
     * DE OBRA = 459,00 PRAZO DE CHEGADA 9 DIAS."), sem "R$" e sem rótulo
     * "Valor:". O nome do produto/serviço vem do campo "Relato do Cliente".
     *
     * Retorna 0 (sem criar nada) se o texto não tiver uma seção "Laudo
     * Técnico" com um valor reconhecível dentro dela, para não interferir
     * com PDFs de outros layouts.
     */
    private function importInforOSFormat(string $text, ?string $documentDate, ?bool $approved, ?string $originalFilename, ?string $selbName, ?string $serviceNumber): int
    {
        if (!preg_match('/laudo\s+t[ée]cnico/iu', $text)) {
            return 0;
        }

        $laudoSection = $this->extractSectionText($text, 'laudo\s+t[ée]cnico', ['equipamento', 'termo\s+entrada', 'anexos']);

        if (!preg_match('/(\d{1,3}(?:\.\d{3})*,\d{2})/u', $laudoSection, $valueMatch)) {
            return 0;
        }

        $product = $this->extractSectionText($text, 'relato\s+do\s+cliente', ['observa[çc][õo]es', 'laudo\s+t[ée]cnico', 'equipamento']);
        $product = trim(preg_replace('/\s+/u', ' ', $product));

        Document::create([
            'product_name' => $product !== '' ? $product : 'Equipamento',
            'service' => $serviceNumber,
            'value' => $this->normalizeValue($valueMatch[1]),
            'document_date' => $documentDate,
            'approved' => $approved,
            'original_filename' => $originalFilename,
            'selb_name' => $selbName,
        ]);

        return 1;
    }

    /**
     * Recorta o texto entre um rótulo/seção inicial (ex: "Laudo Técnico")
     * e o mais próximo dos rótulos de fim informados (ex: "Equipamento",
     * "Termo Entrada"). Usado para procurar valores/textos dentro de uma
     * seção específica do PDF, sem misturar com o resto do documento.
     */
    private function extractSectionText(string $text, string $startPattern, array $endPatterns): string
    {
        if (!preg_match('/' . $startPattern . '/iu', $text, $startMatch, PREG_OFFSET_CAPTURE)) {
            return '';
        }

        $start = $startMatch[0][1] + strlen($startMatch[0][0]);
        $end = strlen($text);

        foreach ($endPatterns as $endPattern) {
            if (preg_match('/' . $endPattern . '/iu', $text, $endMatch, PREG_OFFSET_CAPTURE, $start)) {
                $end = min($end, $endMatch[0][1]);
            }
        }

        return substr($text, $start, max(0, $end - $start));
    }

    /**
     * Procura, em qualquer parte do texto do PDF, o número da OS (Ordem de
     * Serviço) ou do Orçamento, em formatos comuns como:
     * "OS Nº 12345", "O.S.: 12345", "Ordem de Serviço 12345",
     * "Orçamento Nº 4590", "Orçamento: 4590".
     *
     * Retorna o primeiro número encontrado (tenta OS primeiro, depois
     * Orçamento). Heurística — ajuste os padrões aqui se o layout dos seus
     * PDFs identificar esse número de outra forma.
     */
    private function extractServiceNumber(string $text): ?string
    {
        $patterns = [
            // "OS", "O.S." ou "Ordem de Serviço", com ou sem "Nº"/"Número".
            // Os limites de palavra (\b) evitam bater com "os" no meio de
            // outra palavra (ex: "artigos 627", presente em textos de
            // termos/condições - sem eles, isso seria capturado por engano).
            '/(?:ordem\s+de\s+servi[çc]o|\bo\.?\s*s\b\.?)\s*(?:n[º°o]|numero|número)?\.?\s*[:\-]?\s*(\d[\d\.\/\-]{0,20})/iu',
            // "Orçamento", com ou sem "Nº"/"Número"
            '/\bor[çc]amento\b\s*(?:n[º°o]|numero|número)?\.?\s*[:\-]?\s*(\d[\d\.\/\-]{0,20})/iu',
            // Forma curta "Ordem" ou "#Ordem" (comum em sistemas de OS/laudo
            // técnico, ex: "#Ordem: 233"), tentada por último por ser mais
            // genérica.
            '/#?\s*\bordem\b\s*(?:n[º°o]|numero|número)?\.?\s*[:\-]?\s*(\d[\d\.\/\-]{0,20})/iu',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $value = trim($m[1], " \t.-/");

                if ($value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * Percorre as Chaves de Busca do Nome ativas (na ordem em que foram
     * cadastradas) e retorna o valor encontrado logo após a primeira que
     * bater no texto informado. Exemplo: chave cadastrada "SELB" e texto
     * contendo "equipamento de selb: 34ff" retorna "34ff".
     *
     * A busca não diferencia maiúsculas/minúsculas. O valor capturado vai
     * até o fim da linha ou até o próximo "," ";", o que vier primeiro —
     * ajuste esse limite aqui se os nomes de equipamento no seu PDF/e-mail
     * tiverem outro formato.
     */
    private function resolveSelbNameByKeys(string $text): ?string
    {
        $keys = NameSearchKey::where('active', true)->orderBy('id')->pluck('keyword');

        foreach ($keys as $key) {
            $key = trim((string) $key);

            if ($key === '') {
                continue;
            }

            $pattern = '/' . preg_quote($key, '/') . '\s*[:\-]?\s*([^\r\n,;]+)/iu';

            if (preg_match($pattern, $text, $m)) {
                $value = trim($m[1]);

                if ($value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * Tenta extrair linhas no padrão "Descrição ... R$ valor".
     */
    private function importTabularRows(string $text, ?string $documentDate, ?bool $approved, ?string $originalFilename, ?string $selbName = null, ?string $serviceNumber = null): int
    {
        $lines = preg_split('/\r\n|\r|\n/', $text);
        $lines = array_map('trim', $lines);
        $lines = array_filter($lines, fn ($line) => $line !== '');

        // Linhas de totalização/resumo não devem virar itens da tabela. Basta
        // a linha COMEÇAR com uma dessas palavras (não precisa ser só isso e
        // mais nada), porque alguns PDFs colocam várias informações de
        // resumo na mesma linha (ex: "Total: R$ 489,00 Adiantamento: R$
        // 0,00 Faturado") - sem isso, o valor do "Total" seria importado
        // como se fosse mais um item, duplicando a soma dos itens reais.
        $ignoredLabels = '/^(sub\s*-?total|total\s*(geral|final)?|desconto|frete|impostos?|valor\s*total|adiantamento|faturado|saldo)\b/iu';

        $created = 0;

        foreach ($lines as $line) {
            if (preg_match('/^(.*?)\s+R\$\s*([\d\.]+,\d{2}|\d+(?:,\d{2})?)\s*$/u', $line, $matches)) {
                $name = trim($matches[1], " \t\-:.");
                $rawValue = $matches[2];

                if ($name === '' || preg_match($ignoredLabels, $name)) {
                    continue;
                }

                $lineDate = $this->extractFirstDate($line) ?? $documentDate;

                Document::create([
                    'product_name' => $name,
                    'service' => $serviceNumber,
                    'value' => $this->normalizeValue($rawValue),
                    'document_date' => $lineDate,
                    'approved' => $approved,
                    'original_filename' => $originalFilename,
                    'selb_name' => $selbName,
                ]);

                $created++;
            }
        }

        return $created;
    }

    /**
     * Fallback: extrai um único registro procurando por rótulos comuns
     * (Produto:, Serviço:, Valor:, Data:) em qualquer lugar do texto.
     */
    private function importLabeledFallback(string $text, ?string $documentDate, ?bool $approved, ?string $originalFilename, ?string $selbName = null, ?string $serviceNumber = null): int
    {
        $product = $this->extractLabeled($text, ['produto', 'item', 'descrição', 'descricao']);
        // O rótulo explícito "Serviço:" (se existir no PDF) tem prioridade;
        // na ausência dele, usa o número da OS/Orçamento encontrado no texto.
        $service = $this->extractLabeled($text, ['serviço', 'servico']) ?? $serviceNumber;
        $value = $this->extractLabeled($text, ['valor total', 'valor', 'total']);

        // Só cria registro se um VALOR monetário real foi encontrado. PDFs
        // que não são orçamentos de verdade (ex: documentos de protocolo/
        // fluxo interno que vieram junto num e-mail encaminhado) às vezes
        // batem acidentalmente em algum rótulo de produto/serviço, mas nunca
        // têm um valor - isso evita criar linhas de "ruído" na tabela.
        if (!$value) {
            return 0;
        }

        Document::create([
            'product_name' => $product,
            'service' => $service,
            'value' => $this->normalizeValue($value),
            'document_date' => $documentDate,
            'approved' => $approved,
            'original_filename' => $originalFilename,
            'selb_name' => $selbName,
        ]);

        return 1;
    }

    /**
     * Procura por indicação de aprovação/reprovação no texto e, se possível,
     * a data específica de aprovação (rótulo "Aprovação:" ou "Aprovado em:").
     *
     * @return array{approved: ?bool, date: ?string}
     */
    private function extractApproval(string $text): array
    {
        $approved = null;

        // Muitos sistemas de OS/laudo técnico têm um rótulo explícito
        // "Status:" (ex: "Status: ORÇAMENTO", "Status: APROVADO"). Prioriza
        // esse rótulo quando existir, porque procurar "aprovado"/"reprovado"
        // solto no texto inteiro é frágil: os Termos de Entrada desses
        // documentos costumam mencionar a palavra "aprovado" em cláusulas
        // condicionais (ex: "caso não seja aprovado, será cobrada taxa..."),
        // o que geraria um falso "Reprovado" mesmo em orçamentos ainda
        // pendentes.
        if (preg_match('/status\s*[:\-]?\s*([^\r\n]+)/iu', $text, $statusMatch)) {
            $status = $statusMatch[1];

            if (preg_match('/n[ãa]o\s*aprovad[oa]|reprovad[oa]/iu', $status)) {
                $approved = false;
            } elseif (preg_match('/\baprovad[oa]\b/iu', $status)) {
                $approved = true;
            }
            // Outros valores de status (ex: "ORÇAMENTO", "PENDENTE", "EM
            // ANDAMENTO") mantêm $approved como null - ainda não decidido.
        } elseif (preg_match('/n[ãa]o\s+aprovado|reprovado/iu', $text)) {
            $approved = false;
        } elseif (preg_match('/aprovado/iu', $text)) {
            $approved = true;
        }

        $approvalDate = null;

        if (preg_match('/aprova[çc][ãa]o\s*[:\-]?\s*(\d{2}[\/\-]\d{2}[\/\-]\d{4})/iu', $text, $m)) {
            $approvalDate = $this->parseDate($m[1]);
        } elseif (preg_match('/aprovado\s*(?:em)?\s*[:\-]?\s*(\d{2}[\/\-]\d{2}[\/\-]\d{4})/iu', $text, $m)) {
            $approvalDate = $this->parseDate($m[1]);
        }

        return ['approved' => $approved, 'date' => $approvalDate];
    }

    /**
     * Extrai a primeira data no formato dd/mm/yyyy ou dd-mm-yyyy encontrada no texto.
     */
    private function extractFirstDate(string $text): ?string
    {
        if (preg_match('/\b(\d{2})[\/\-](\d{2})[\/\-](\d{4})\b/', $text, $m)) {
            return $this->parseDate("{$m[1]}/{$m[2]}/{$m[3]}");
        }

        return null;
    }

    private function parseDate(string $raw): ?string
    {
        $raw = str_replace('-', '/', $raw);

        try {
            return Carbon::createFromFormat('d/m/Y', $raw)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Procura por um rótulo (ex: "Produto:") seguido de um valor na mesma linha.
     */
    private function extractLabeled(string $text, array $labels): ?string
    {
        foreach ($labels as $label) {
            $pattern = '/' . preg_quote($label, '/') . '\s*[:\-]\s*(.+)/iu';

            if (preg_match($pattern, $text, $m)) {
                $firstLine = explode("\n", trim($m[1]))[0];

                return trim($firstLine);
            }
        }

        return null;
    }

    /**
     * Converte um valor no formato brasileiro (1.234,56) para float (1234.56).
     */
    private function normalizeValue(string $raw): float
    {
        $raw = str_replace('.', '', $raw);
        $raw = str_replace(',', '.', $raw);

        return (float) $raw;
    }
}
