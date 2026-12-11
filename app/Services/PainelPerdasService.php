<?php

namespace App\Services;

use App\Models\Perda;
use Carbon\CarbonImmutable;

class PainelPerdasService
{
    public function mensal(int $mes, int $ano, ?int $produto = null, ?int $setor = null): array
    {
        $inicio = CarbonImmutable::create($ano, $mes, 1, 0, 0, 0, 'America/Sao_Paulo');
        $fim = $inicio->endOfMonth()->startOfDay();
        $consulta = Perda::query()->whereDate('data_perda', '>=', $inicio->toDateString())->whereDate('data_perda', '<=', $fim->toDateString())
            ->when($produto, fn ($q) => $q->where('produto_id', $produto))
            ->when($setor, fn ($q) => $q->where('setor_id', $setor));
        // O valor salvo na perda preserva o preço histórico; não usar o preço atual do produto.
        $totais = (clone $consulta)->selectRaw('COUNT(*) as registros, COALESCE(SUM(quantidade), 0) as quantidade, COALESCE(SUM(valor_total), 0) as prejuizo')->first();
        $porProduto = (clone $consulta)->with('produto')->select('produto_id')->selectRaw('COUNT(*) as registros, SUM(quantidade) as quantidade, SUM(valor_total) as prejuizo')
            ->groupBy('produto_id')->orderByDesc('quantidade')->orderByDesc('prejuizo')->orderBy('produto_id')->get();
        $porSetor = (clone $consulta)->with('setor')->select('setor_id')->selectRaw('COUNT(*) as registros, SUM(quantidade) as quantidade, SUM(valor_total) as prejuizo')
            ->groupBy('setor_id')->orderByDesc('prejuizo')->orderBy('setor_id')->get();
        $motivos = (clone $consulta)->select('motivo')->selectRaw('COUNT(*) as registros, SUM(quantidade) as quantidade, SUM(valor_total) as prejuizo')
            ->groupBy('motivo')->orderByDesc('registros')->orderByDesc('quantidade')->orderBy('motivo')->get();
        $agrupados = (clone $consulta)->selectRaw('DATE(data_perda) as dia, SUM(quantidade) as quantidade, SUM(valor_total) as prejuizo')
            ->groupByRaw('DATE(data_perda)')->get()->keyBy('dia');
        $dias = collect();
        for ($data = $inicio; $data->lte($fim); $data = $data->addDay()) {
            $registro = $agrupados->get($data->toDateString());
            $dias->push(['data' => $data, 'quantidade' => (int) ($registro?->quantidade ?? 0), 'prejuizo' => $registro?->prejuizo ?? '0.00']);
        }

        return compact('inicio', 'fim', 'totais', 'porProduto', 'porSetor', 'motivos', 'dias');
    }
}
