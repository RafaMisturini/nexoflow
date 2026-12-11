<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportacaoCsvService
{
    public function baixar(Builder $consulta, array $cabecalhos, callable $montarLinha, array $rodape, string $nomeArquivo): StreamedResponse
    {
        // A coleção preguiçosa exporta todas as páginas sem carregar a consulta inteira.
        return $this->baixarLinhas($consulta->lazy(500)->map($montarLinha), $cabecalhos, $rodape, $nomeArquivo);
    }

    public function baixarLinhas(iterable $linhas, array $cabecalhos, array $rodape, string $nomeArquivo): StreamedResponse
    {
        return response()->streamDownload(function () use ($linhas, $cabecalhos, $rodape) {
            $arquivo = fopen('php://output', 'w');
            // Marca UTF-8 para o Excel reconhecer os acentos.
            fwrite($arquivo, "\xEF\xBB\xBF");
            fputcsv($arquivo, array_map(fn ($valor) => $this->protegerCelula($valor), $cabecalhos), ';', '"', '');

            foreach ($linhas as $linha) {
                $linhaProtegida = [];
                foreach ($linha as $celula) {
                    $linhaProtegida[] = $this->protegerCelula($celula);
                }
                fputcsv($arquivo, $linhaProtegida, ';', '"', '');
            }

            fputcsv($arquivo, $rodape, ';', '"', '');
            fclose($arquivo);
        }, $nomeArquivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function protegerCelula(mixed $valor): string
    {
        $texto = (string) $valor;
        $pareceFormula = preg_match('/^[\s\x{FEFF}]*[=+@-]|^[\t\r\n]/u', $texto);
        if ($pareceFormula) {
            return "'".$texto;
        }

        return $texto;
    }
}
