<?php

namespace App\Http\Controllers;

use App\Services\PdfImportService;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    public function create()
    {
        return view('upload.index');
    }

    /**
     * Recebe um ou mais PDFs enviados (via drag-and-drop ou seleção manual),
     * armazena e dispara a extração das informações de cada um.
     */
    public function store(Request $request, PdfImportService $importer)
    {
        $request->validate([
            'pdfs' => ['required', 'array', 'min:1'],
            'pdfs.*' => ['file', 'mimes:pdf', 'max:20480'],
            'selb_name' => ['nullable', 'string', 'max:255'],
        ], [
            'pdfs.required' => 'Selecione ao menos um arquivo PDF.',
            'pdfs.*.mimes' => 'Todos os arquivos precisam ser PDF.',
            'pdfs.*.max' => 'Cada arquivo pode ter no máximo 20MB.',
        ]);

        $selbName = $request->input('selb_name');
        $totalCreated = 0;
        $processed = 0;

        foreach ($request->file('pdfs') as $file) {
            $originalName = $file->getClientOriginalName();
            $path = $file->store('pdfs');
            $fullPath = storage_path('app/' . $path);

            $totalCreated += $importer->importFromPath($fullPath, $originalName, $selbName);
            $processed++;
        }

        if ($totalCreated === 0) {
            return back()->with(
                'status',
                "Foram enviados {$processed} arquivo(s), mas nenhuma informação reconhecível foi encontrada. Verifique o layout do PDF (veja o README)."
            );
        }

        return redirect()
            ->route('documents.index')
            ->with('status', "{$processed} arquivo(s) processado(s), {$totalCreated} registro(s) importado(s) com sucesso.");
    }
}
