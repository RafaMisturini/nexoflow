<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class RelatorioPdfService
{
    public function abrir(string $html, string $nomeArquivo): Response
    {
        $cache = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($cache);

        $opcoes = new Options;
        $opcoes->setDefaultFont('DejaVu Sans');
        $opcoes->setFontCache($cache);
        $opcoes->setIsRemoteEnabled(false);
        $opcoes->setIsPhpEnabled(false);
        $opcoes->setIsJavascriptEnabled(false);

        $documento = new Dompdf($opcoes);
        $documento->loadHtml($html, 'UTF-8');
        $documento->setPaper('A4', 'landscape');
        $documento->render();

        return response($documento->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$nomeArquivo.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
