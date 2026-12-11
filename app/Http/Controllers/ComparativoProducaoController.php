<?php

namespace App\Http\Controllers;

use App\Models\Perda;
use App\Models\Producao;
use App\Models\ProducaoInjetora;
use App\Support\FormatoBr;
use App\Services\ExportacaoCsvService;
use App\Services\RelatorioPdfService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ComparativoProducaoController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()->ativo && $request->user()->perfil === 'gerente', 403);
        $dados = $request->validate([
            'mes' => ['nullable', 'integer', 'between:1,12'],
            'ano' => ['nullable', 'integer', 'between:2000,2100'],
            'data' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'formato' => ['nullable', 'in:tela,imprimir,csv,pdf'],
        ]);
        $hoje = CarbonImmutable::now('America/Sao_Paulo');
        $mes = $dados['mes'] ?? $hoje->month;
        $ano = $dados['ano'] ?? $hoje->year;
        $inicio = $hoje->setDate($ano, $mes, 1)->startOfDay();
        $fim = $inicio->endOfMonth();
        $dataSelecionada = $dados['data'] ?? null;
        if ($dataSelecionada) {
            $inicio = CarbonImmutable::parse($dataSelecionada, 'America/Sao_Paulo')->startOfDay();
            $fim = $inicio->endOfDay();
            $mes = $inicio->month;
            $ano = $inicio->year;
        }
        $filtros = ['data' => $dataSelecionada, 'mes' => $mes, 'ano' => $ano, 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()];

        $acabamento = Producao::whereHas('colaborador.setor', fn ($setor) => $setor->whereRaw('LOWER(TRIM(nome)) = ?', ['acabamento']));
        $injetadas = $this->porDia(ProducaoInjetora::query(), 'data_producao', $filtros);
        $cubas = $this->porDia((clone $acabamento)->where('tipo_produto', 'cuba'), 'data_producao', $filtros);
        $tampos = $this->porDia($acabamento->where('tipo_produto', 'tampo'), 'data_producao', $filtros);
        $avariadas = $this->porDia(Perda::query(), 'data_perda', $filtros);

        $datas = $injetadas->keys()->merge($cubas->keys())->merge($tampos->keys())->merge($avariadas->keys())->unique()->sort();
        $saldo = 0;
        $diasPendentes = 0;
        $linhas = [];
        $detalhes = [];
        foreach ($datas as $data) {
            $temAcabamento = $cubas->has($data) || $tampos->has($data);
            $acabadas = $cubas->get($data, 0) + $tampos->get($data, 0);
            $avarias = $avariadas->get($data, 0);
            $diferenca = 'A conferir';
            if ($injetadas->has($data) && $temAcabamento) {
                $diferenca = $injetadas->get($data) - $acabadas - $avarias;
                $saldo += $diferenca;
            } else {
                $diasPendentes++;
            }

            $dia = FormatoBr::data($data);
            $linhas[] = [$dia, $injetadas->get($data, '—'), $temAcabamento ? $acabadas : '—', $avarias, $diferenca];
            $detalhes[] = [$dia, $cubas->get($data, '—'), $tampos->get($data, '—')];
        }

        $totalInjetado = $injetadas->sum();
        $totalAcabado = $cubas->sum() + $tampos->sum();
        $totalAvariado = $avariadas->sum();
        $saldo = $datas->count() > $diasPendentes ? $saldo : null;
        $titulo = 'Injetora × Acabamento';
        $tipo = 'comparativo';
        $cabecalhos = ['Data', 'Injetadas', 'Acabadas', 'Avariadas', 'Diferença do dia'];
        $descricao = 'Diferença = injetadas − acabadas − avariadas. — indica falta de lançamento. A diferença do período soma apenas dias com Injetora e Acabamento registrados.';
        $contexto = [$dataSelecionada ? 'Comparativo diário' : 'Comparativo mensal'];
        $saldoExibido = $saldo ?? '—';
        $resumoImpressao = "Injetadas: $totalInjetado · Acabadas: $totalAcabado · Avariadas: $totalAvariado · Diferença acumulada: $saldoExibido · Dias a conferir: $diasPendentes";
        if (($dados['formato'] ?? '') === 'csv') {
            return app(ExportacaoCsvService::class)->baixarLinhas($linhas, $cabecalhos,
                ['TOTAL', $totalInjetado, $totalAcabado, $totalAvariado, $saldoExibido],
                'nexoflow-comparativo-'.$filtros['inicio'].'-a-'.$filtros['fim'].'.csv');
        }
        $pdf = ($dados['formato'] ?? '') === 'pdf';
        $vista = $pdf || ($dados['formato'] ?? '') === 'imprimir' ? 'relatorios.imprimir' : 'relatorios.comparativo';

        $conteudo = view($vista, compact('tipo', 'titulo', 'mes', 'ano', 'dataSelecionada', 'filtros', 'cabecalhos', 'linhas', 'totalInjetado', 'totalAcabado', 'totalAvariado', 'saldo', 'diasPendentes', 'detalhes', 'descricao', 'contexto', 'resumoImpressao', 'pdf'));

        return $pdf
            ? app(RelatorioPdfService::class)->abrir($conteudo->render(), 'nexoflow-comparativo-'.$filtros['inicio'].'-a-'.$filtros['fim'].'.pdf')
            : $conteudo;
    }

    private function porDia(Builder $consulta, string $coluna, array $filtros)
    {
        return $consulta->whereDate($coluna, '>=', $filtros['inicio'])->whereDate($coluna, '<=', $filtros['fim'])
            ->selectRaw("DATE($coluna) as dia, SUM(quantidade) as total")
            ->groupByRaw("DATE($coluna)")
            ->pluck('total', 'dia');
    }
}
