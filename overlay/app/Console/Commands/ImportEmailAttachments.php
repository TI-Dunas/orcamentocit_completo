<?php

namespace App\Console\Commands;

use App\Services\EmailImportService;
use Illuminate\Console\Command;

class ImportEmailAttachments extends Command
{
    protected $signature = 'email:import';

    protected $description = 'Verifica a caixa de e-mail configurada e importa PDFs de remetentes autorizados';

    public function handle(EmailImportService $service): int
    {
        $result = $service->run();

        $this->info("Processados: {$result['processed']} | Importados: {$result['imported']} | {$result['message']}");

        return self::SUCCESS;
    }
}
