<?php

namespace App\Services;

use App\Models\AllowedSender;
use App\Models\EmailSetting;
use App\Models\SubjectKeyword;
use Illuminate\Support\Facades\Log;
use Webklex\PHPIMAP\ClientManager;

class EmailImportService
{
    public function __construct(private PdfImportService $pdfImporter)
    {
    }

    /**
     * Conecta na caixa de e-mail configurada, procura mensagens não lidas
     * vindas de remetentes autorizados, baixa os anexos PDF e importa cada
     * um usando o mesmo PdfImportService do upload manual.
     *
     * @return array{processed:int, imported:int, skipped:int, message:string}
     */
    public function run(): array
    {
        $settings = EmailSetting::first();

        if (!$settings || !$settings->active) {
            return [
                'processed' => 0,
                'imported' => 0,
                'skipped' => 0,
                'message' => 'Configuração de e-mail inativa ou não cadastrada.',
            ];
        }

        $allowedSenders = AllowedSender::where('active', true)
            ->pluck('email')
            ->map(fn ($email) => strtolower(trim($email)))
            ->all();

        if (empty($allowedSenders)) {
            return [
                'processed' => 0,
                'imported' => 0,
                'skipped' => 0,
                'message' => 'Nenhum remetente autorizado cadastrado.',
            ];
        }

        $processed = 0;
        $imported = 0;

        try {
            $clientManager = new ClientManager();

            $client = $clientManager->make([
                'host' => $settings->imap_host,
                'port' => $settings->imap_port,
                'encryption' => $settings->imap_encryption ?: 'ssl',
                'validate_cert' => true,
                'username' => $settings->username,
                'password' => $settings->password,
                'protocol' => 'imap',
            ]);

            $client->connect();

            $folder = $client->getFolder('INBOX');
            $messages = $folder->query()->unseen()->get();

            foreach ($messages as $message) {
                $processed++;

                if (!$this->subjectMatchesKeywords($message)) {
                    unset($message);
                    continue;
                }

                $senderEmail = $this->extractSenderEmail($message);

                if (!$senderEmail || !in_array($senderEmail, $allowedSenders, true)) {
                    Log::info("E-mail import: mensagem ignorada - remetente '{$senderEmail}' não está na lista de autorizados.");
                    continue;
                }

                $senderRecord = AllowedSender::whereRaw('LOWER(email) = ?', [$senderEmail])->first();
                $selbName = ($senderRecord && $senderRecord->name) ? $senderRecord->name : $senderEmail;

                $emailText = $this->extractEmailText($message);

                $attachmentCount = 0;

                try {
                    $attachmentCount = $message->getAttachments()->count();
                } catch (\Throwable $e) {
                    Log::warning('E-mail import: falha ao contar anexos - ' . $e->getMessage());
                }

                if ($attachmentCount === 0) {
                    Log::info("E-mail import: e-mail de '{$senderEmail}' não tinha nenhum anexo.");
                }

                $importedFromThisEmail = $this->processAttachments($message, $selbName, $emailText);

                if ($attachmentCount > 0 && $importedFromThisEmail === 0) {
                    Log::info("E-mail import: e-mail de '{$senderEmail}' tinha {$attachmentCount} anexo(s), mas nenhum registro foi extraído (verifique se são PDFs com extensão .pdf e se o layout é reconhecível).");
                }

                $imported += $importedFromThisEmail;

                try {
                    $message->setFlag('Seen');
                } catch (\Throwable $e) {
                    Log::warning('E-mail import: falha ao marcar mensagem como lida - ' . $e->getMessage());
                }

                // Libera memória explicitamente antes de seguir para o próximo
                // e-mail, para reduzir o acúmulo em caixas com muitas mensagens.
                unset($message);
                gc_collect_cycles();
            }

            $client->disconnect();
        } catch (\Throwable $e) {
            Log::error('E-mail import: falha ao conectar/consultar a caixa via IMAP - ' . $e->getMessage());

            return [
                'processed' => $processed,
                'imported' => $imported,
                'skipped' => 0,
                'message' => 'Erro ao conectar: ' . $e->getMessage(),
            ];
        }

        return [
            'processed' => $processed,
            'imported' => $imported,
            'skipped' => max(0, $processed - $imported),
            'message' => 'Concluído.',
        ];
    }

    /**
     * Verifica se o assunto do e-mail contém alguma das Palavras-chave de
     * Assunto cadastradas em Config. E-mail (não diferencia maiúsculas/
     * minúsculas nem acentos - "orçamento" bate com "Orcamento", por
     * exemplo). Se nenhuma palavra-chave estiver cadastrada (ex: alguém
     * removeu todas), cai de volta no comportamento original do sistema:
     * procurar por "orçamento"/"orçamentos".
     */
    private function subjectMatchesKeywords($message): bool
    {
        try {
            $subject = (string) $message->getSubject();
        } catch (\Throwable $e) {
            Log::warning('E-mail import: falha ao ler assunto - ' . $e->getMessage());

            return false;
        }

        // O assunto pode chegar codificado em MIME (ex: "=?UTF-8?Q?...?="),
        // comum quando o e-mail tem acentos. Decodifica antes de comparar.
        $subjectDecoded = mb_decode_mimeheader($subject);
        $normalizedSubject = $this->normalizeForMatch($subjectDecoded);

        $keywords = SubjectKeyword::where('active', true)
            ->orderBy('id')
            ->pluck('keyword')
            ->all();

        if (empty($keywords)) {
            $matches = (bool) preg_match('/or[çc]amentos?/u', $normalizedSubject);

            if (!$matches) {
                Log::info("E-mail import: assunto lido foi \"{$subjectDecoded}\" - não contém \"orçamento\"/\"orçamentos\" (nenhuma palavra-chave cadastrada, usando padrão).");
            }

            return $matches;
        }

        foreach ($keywords as $keyword) {
            $normalizedKeyword = $this->normalizeForMatch(trim((string) $keyword));

            if ($normalizedKeyword !== '' && mb_strpos($normalizedSubject, $normalizedKeyword) !== false) {
                return true;
            }
        }

        Log::info("E-mail import: assunto lido foi \"{$subjectDecoded}\" - não contém nenhuma das palavras-chave de assunto cadastradas.");

        return false;
    }

    /**
     * Deixa o texto em minúsculas e sem acentuação, para que a comparação de
     * palavras-chave não dependa de o remetente ter digitado com ou sem
     * acento (ex: "orçamento" bate com "orcamento").
     */
    private function normalizeForMatch(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        $withAccents = ['á', 'à', 'ã', 'â', 'ä', 'é', 'è', 'ê', 'ë', 'í', 'ì', 'î', 'ï', 'ó', 'ò', 'õ', 'ô', 'ö', 'ú', 'ù', 'û', 'ü', 'ç', 'ñ'];
        $withoutAccents = ['a', 'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'c', 'n'];

        return str_replace($withAccents, $withoutAccents, $text);
    }

    private function extractSenderEmail($message): ?string
    {
        try {
            $from = $message->getFrom();
        } catch (\Throwable $e) {
            Log::warning('E-mail import: falha ao ler remetente - ' . $e->getMessage());

            return null;
        }

        if (!$from) {
            return null;
        }

        $address = $this->firstAddressFrom($from);

        if ($address && isset($address->mail) && $address->mail) {
            return strtolower(trim($address->mail));
        }

        Log::warning('E-mail import: não foi possível extrair o e-mail do remetente (formato inesperado retornado pela biblioteca IMAP).');

        return null;
    }

    /**
     * getFrom() pode retornar formatos diferentes dependendo da versão da
     * biblioteca: um único Address, um array de Address, ou um objeto
     * "Attribute" que não implementa Countable mas é iterável/indexável.
     * Tentamos os três formatos, na ordem mais provável.
     */
    private function firstAddressFrom($from)
    {
        // Já é o próprio endereço (objeto com propriedade "mail")
        if (is_object($from) && property_exists($from, 'mail')) {
            return $from;
        }

        // Acesso por índice (array simples ou objeto com ArrayAccess)
        try {
            if (isset($from[0])) {
                return $from[0];
            }
        } catch (\Throwable $e) {
            // segue para a próxima tentativa
        }

        // Iteração (objeto Traversable/IteratorAggregate)
        try {
            foreach ($from as $item) {
                return $item;
            }
        } catch (\Throwable $e) {
            // segue para a próxima tentativa
        }

        return null;
    }

    /**
     * Monta um texto único com o assunto e o corpo do e-mail (texto puro,
     * ou HTML com as tags removidas se não houver versão em texto puro),
     * usado para procurar as Chaves de Busca do Nome também no conteúdo do
     * e-mail, além do texto do PDF anexado.
     */
    private function extractEmailText($message): string
    {
        $parts = [];

        try {
            $parts[] = mb_decode_mimeheader((string) $message->getSubject());
        } catch (\Throwable $e) {
            // segue sem o assunto
        }

        try {
            $textBody = (string) $message->getTextBody();

            if (trim($textBody) !== '') {
                $parts[] = $textBody;
            } else {
                $htmlBody = (string) $message->getHTMLBody();

                if (trim($htmlBody) !== '') {
                    $parts[] = trim(strip_tags($htmlBody));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('E-mail import: falha ao ler o corpo do e-mail para busca de chaves - ' . $e->getMessage());
        }

        return implode("\n", $parts);
    }

    private function processAttachments($message, string $selbName, string $emailText = ''): int
    {
        $imported = 0;

        try {
            $attachments = $message->getAttachments();
        } catch (\Throwable $e) {
            Log::warning('E-mail import: falha ao ler anexos - ' . $e->getMessage());

            return 0;
        }

        $destinationDir = storage_path('app/pdfs');

        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0775, true);
        }

        foreach ($attachments as $attachment) {
            try {
                $originalName = $attachment->getName() ?: (uniqid('anexo_') . '.pdf');
                $originalName = mb_decode_mimeheader($originalName);
                $isPdfByExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) === 'pdf';

                $isPdfByMime = false;
                try {
                    $mime = method_exists($attachment, 'getMimeType') ? $attachment->getMimeType() : null;
                    $isPdfByMime = $mime && str_contains(strtolower($mime), 'pdf');
                } catch (\Throwable $e) {
                    // getMimeType pode não existir em todas as versões; ignora e segue só pela extensão
                }

                if (!$isPdfByExtension && !$isPdfByMime) {
                    Log::info("E-mail import: anexo '{$originalName}' ignorado (não reconhecido como PDF).");
                    continue;
                }

                $storedName = uniqid('email_') . '_' . preg_replace('/[^A-Za-z0-9_.\-]/', '_', $originalName);

                if (!str_ends_with(strtolower($storedName), '.pdf')) {
                    $storedName .= '.pdf';
                }

                $attachment->save($destinationDir . '/', $storedName);

                $fullPath = $destinationDir . '/' . $storedName;

                $count = $this->pdfImporter->importFromPath($fullPath, $originalName, $selbName, $emailText);

                if ($count === 0) {
                    Log::info("E-mail import: anexo '{$originalName}' foi baixado, mas nenhum registro foi extraído dele.");
                }

                $imported += $count;
            } catch (\Throwable $e) {
                Log::warning('E-mail import: falha ao processar anexo - ' . $e->getMessage());
            }
        }

        return $imported;
    }
}
