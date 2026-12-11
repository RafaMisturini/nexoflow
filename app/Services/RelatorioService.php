<?php

namespace App\Services;

use App\Models\Perda;
use App\Models\Producao;
use App\Models\User;
use App\Support\TipoProduto;
use Illuminate\Database\Eloquent\Builder;

class RelatorioService
{
    public function consulta(string $tipo, array $filtros, User $usuario): Builder
    {
        $perdas = $tipo === 'perdas';
        $consulta = $perdas ? Perda::with(['produto', 'setor', 'usuario']) : Producao::with(['colaborador.setor', 'usuario']);
        $data = $perdas ? 'data_perda' : 'data_producao';
        $consulta->whereDate($data, '>=', $filtros['inicio'])->whereDate($data, '<=', $filtros['fim']);
        if (! $perdas) $consulta->whereHas('colaborador.setor', fn ($setor) => $setor->whereRaw('LOWER(TRIM(nome)) = ?', ['acabamento']));
        if (! $perdas && $usuario->perfil === 'embalador') {
            $consulta->where('usuario_id', $usuario->id);
        }
        if ($perdas && ! empty($filtros['setor_id'])) {
            $consulta->where('setor_id', $filtros['setor_id']);
        }
        if ($perdas && ! empty($filtros['produto_id'])) {
            $consulta->where('produto_id', $filtros['produto_id']);
        }
        if (! $perdas && ! empty($filtros['colaborador_id'])) {
            $consulta->where('colaborador_id', $filtros['colaborador_id']);
        }
        if (! $perdas && ! empty($filtros['tipo_produto'])) {
            $consulta->where('tipo_produto', $filtros['tipo_produto']);
        }

        return $consulta;
    }

    public function cabecalhos(string $tipo): array
    {
        return $tipo === 'perdas'
            ? ['Data', 'Referência', 'Setor', 'Quantidade', 'Valor unitário histórico (R$)', 'Prejuízo estimado (R$)', 'Motivo', 'Responsável']
            : ['Data', 'Colaborador', 'Tipo de produto', 'Quantidade', 'Dias trabalhados', 'Responsável'];
    }

    public function linha(string $tipo, $registro): array
    {
        if ($tipo === 'perdas') {
            return [$registro->data_perda->format('d/m/Y'), $registro->produto?->codigo, $registro->setor?->nome, $registro->quantidade,
                str_replace('.', ',', $registro->valor_unitario_registrado), str_replace('.', ',', $registro->valor_total), $registro->motivo, $registro->usuario?->name];
        }

        return [$registro->data_producao->format('d/m/Y'), $registro->colaborador?->nome, TipoProduto::rotulo($registro->tipo_produto), $registro->quantidade,
            $registro->dias_equivalentes === null ? 'Não informado' : str_replace('.', ',', $registro->dias_equivalentes), $registro->usuario?->name];
    }

    public function celulaCsv(mixed $valor): string
    {
        return app(ExportacaoCsvService::class)->protegerCelula($valor);
    }
    public function matrizAcabamento(Builder $consulta): array
    {
        $celulas = (clone $consulta)->reorder()->with('colaborador')->select('colaborador_id', 'tipo_produto')
            ->selectRaw('DATE(data_producao) as dia, SUM(quantidade) as pecas, SUM(dias_equivalentes) as dias_trabalhados, COUNT(*) - COUNT(dias_equivalentes) as dias_ausentes')
            ->groupByRaw('DATE(data_producao)')->groupBy('colaborador_id', 'tipo_produto')->orderBy('dia')->get();
        $pessoas = $celulas->mapWithKeys(fn ($c) => [$c->colaborador_id => $c->colaborador?->nome ?? 'Sem cadastro'])->sort(SORT_NATURAL | SORT_FLAG_CASE);
        $dias = $celulas->groupBy('dia')->map(fn ($registros) => $registros->mapWithKeys(fn ($c) => [$c->colaborador_id.'-'.$c->tipo_produto => (int) $c->pecas]));
        $indicadores = $celulas->groupBy('colaborador_id')->map(function ($registros) {
            $dias = (float) $registros->sum('dias_trabalhados');
            $pecas = (int) $registros->sum('pecas');
            $completo = (int) $registros->sum('dias_ausentes') === 0;

            return ['pecas' => $pecas, 'dias' => $completo ? $dias : null,
                'media' => $completo && $dias > 0 ? $pecas / $dias : null];
        });
        return compact('pessoas', 'dias', 'indicadores');
    }

    public function matrizDetalhadaAcabamento(Builder $consulta): array
    {
        $registros = (clone $consulta)->reorder()->with('colaborador')->orderBy('data_producao')->orderBy('id')->get();
        $pessoas = $registros->mapWithKeys(fn ($r) => [$r->colaborador_id => $r->colaborador?->nome ?? 'Sem cadastro'])->sort(SORT_NATURAL | SORT_FLAG_CASE);
        $dias = $registros->groupBy(fn ($r) => $r->data_producao->format('Y-m-d'))
            ->map(fn ($itens) => $itens->groupBy('colaborador_id')->map(fn ($lancamentos) => $lancamentos->values()));
        $indicadores = $registros->groupBy('colaborador_id')->map(function ($itens) {
            $pecas = (int) $itens->sum('quantidade');
            $dias = (float) $itens->sum('dias_equivalentes');

            return ['pecas' => $pecas, 'dias' => $dias,
                'media' => $dias > 0 && ! $itens->contains(fn ($r) => $r->dias_equivalentes === null) ? $pecas / $dias : null];
        });

        return compact('pessoas', 'dias', 'indicadores');
    }
}
