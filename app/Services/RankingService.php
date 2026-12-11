<?php

namespace App\Services;

use App\Models\Colaborador;
use App\Models\Producao;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RankingService
{
    public function mensal(int $mes, int $ano, ?string $tipoProduto = null)
    {
        $totaisPorColaborador = $this->consultarTotaisPorColaborador($mes, $ano, $tipoProduto);
        $ranking = Colaborador::withTrashed()->with('setor')->joinSub(clone $totaisPorColaborador, 'resumo', function ($juncao) {
            $juncao->on('colaboradores.id', '=', 'resumo.colaborador_id');
        })->select('colaboradores.*', 'resumo.total_produzido', 'resumo.cubas', 'resumo.tampos')
            ->orderByDesc('resumo.total_produzido')->orderBy('colaboradores.id')->paginate(20)->withQueryString();

        foreach ($ranking as $colaborador) {
            $colaborador->posicao = $this->calcularPosicao($totaisPorColaborador, (int) $colaborador->total_produzido);
        }

        return $ranking;
    }

    private function consultarTotaisPorColaborador(int $mes, int $ano, ?string $tipoProduto): Builder
    {
        $inicio = CarbonImmutable::create($ano, $mes, 1, 0, 0, 0, 'America/Sao_Paulo');
        $consulta = Producao::whereDate('data_producao', '>=', $inicio->toDateString())
            ->whereDate('data_producao', '<=', $inicio->endOfMonth()->toDateString());
        if ($tipoProduto) {
            $consulta->where('tipo_produto', $tipoProduto);
        }

        // O banco soma as peças antes da paginação, sem carregar cada lançamento.
        return $consulta->select('colaborador_id')->selectRaw("SUM(quantidade) as total_produzido,
            SUM(CASE WHEN tipo_produto = 'cuba' THEN quantidade ELSE 0 END) as cubas,
            SUM(CASE WHEN tipo_produto = 'tampo' THEN quantidade ELSE 0 END) as tampos")
            ->groupBy('colaborador_id');
    }

    private function calcularPosicao(Builder $totaisPorColaborador, int $quantidade): int
    {
        // Posição = um + número de pessoas que produziram mais. Empates ficam iguais.
        $pessoasComMaisProducao = DB::query()->fromSub(clone $totaisPorColaborador, 'totais')
            ->where('total_produzido', '>', $quantidade)->count();

        return 1 + $pessoasComMaisProducao;
    }
}
