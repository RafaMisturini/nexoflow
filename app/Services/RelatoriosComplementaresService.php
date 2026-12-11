<?php

namespace App\Services;

use App\Models\Pontuacao;
use App\Models\ProducaoInjetora;
use App\Support\FormatoBr;
use Illuminate\Database\Eloquent\Builder;

class RelatoriosComplementaresService
{
    public function consulta(string $tipo, array $filtros): Builder
    {
        if ($tipo === 'injetora') {
            $consulta = ProducaoInjetora::with('usuario')
                ->whereDate('data_producao', '>=', $filtros['inicio'])
                ->whereDate('data_producao', '<=', $filtros['fim']);
            if (! empty($filtros['produto_id'])) {
                $consulta->where('produto_id', $filtros['produto_id']);
            }

            return $consulta->orderBy('data_producao')->orderBy('id');
        }
        $consulta = Pontuacao::with(['colaborador.setor', 'usuario'])
            ->where('mes', $filtros['mes'])->where('ano', $filtros['ano']);
        if (! empty($filtros['colaborador_id'])) {
            $consulta->where('colaborador_id', $filtros['colaborador_id']);
        }
        if (! empty($filtros['setor_id'])) {
            $consulta->whereHas('colaborador', function ($colaborador) use ($filtros) {
                $colaborador->where('setor_id', $filtros['setor_id']);
            });
        }
        $situacao = $filtros['status'] ?? null;
        if ($situacao) {
            $consulta->where('premio_dados->status', $situacao);
        }

        return $consulta->orderBy('colaborador_id')->orderBy('id');
    }

    public function cabecalhos(string $tipo): array
    {
        return $tipo === 'injetora' ? ['Data', 'Referência', 'Quantidade', 'Responsável']
            : ['Competência', 'Colaborador', 'Setor atual', 'Pontos / 100', 'Percentual registrado', 'Prêmio estimado (R$)', 'Situação', 'Período preservado'];
    }

    public function linha(string $tipo, $registro): array
    {
        if ($tipo === 'injetora') {
            return [$registro->data_producao->format('d/m/Y'), $registro->codigo_modelo, $registro->quantidade, $registro->usuario?->name];
        }
        $premio = $registro->premio_dados;

        return [sprintf('%02d/%04d', $registro->mes, $registro->ano), $registro->colaborador?->nome, $registro->colaborador?->setor?->nome,
            str_replace('.', ',', $registro->pontuacao), isset($premio['percentual']) ? str_replace('.', ',', (string) $premio['percentual']).'%' : 'Não registrado',
            isset($premio['valor_centavos']) ? number_format($premio['valor_centavos'] / 100, 2, ',', '') : 'Não registrado',
            $premio ? ucfirst($premio['status'] ?? 'Não informado') : 'Avaliação anterior',
            $premio ? FormatoBr::data($premio['inicio']).' a '.FormatoBr::data($premio['fim']) : 'Não registrado'];
    }

    public function resumo(string $tipo, Builder $consulta): array
    {
        if ($tipo === 'injetora') {
            $totais = (clone $consulta)->reorder()->selectRaw('COUNT(*) as registros, COUNT(DISTINCT DATE(data_producao)) as dias, COALESCE(SUM(quantidade), 0) as quantidade')->first();

            return ['Registros' => (int) $totais->registros, 'Dias trabalhados' => (int) $totais->dias, 'Peças produzidas' => (int) $totais->quantidade];
        }
        $registros = (clone $consulta)->withoutEagerLoads()->get(['id', 'premio_dados']);
        $aprovadas = 0;
        $rascunhos = 0;
        $semValorRegistrado = 0;
        $totalCentavos = 0;
        foreach ($registros as $registro) {
            $premio = $registro->premio_dados;
            if (($premio['status'] ?? '') === 'aprovado') {
                $aprovadas++;
            }
            if (($premio['status'] ?? '') === 'rascunho') {
                $rascunhos++;
            }
            if (! isset($premio['valor_centavos'])) {
                $semValorRegistrado++;
            }
            $totalCentavos += $premio['valor_centavos'] ?? 0;
        }

        return ['Avaliações registradas' => $registros->count(), 'Aprovadas' => $aprovadas,
            'Rascunhos' => $rascunhos, 'Valores não registrados' => $semValorRegistrado,
            'Total estimado (R$)' => number_format($totalCentavos / 100, 2, ',', '')];
    }
}
