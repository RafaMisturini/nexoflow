<?php

namespace App\Http\Controllers;

use App\Models\Colaborador;
use App\Models\Produto;
use App\Models\Setor;
use App\Services\ExportacaoCsvService;
use App\Services\RelatoriosComplementaresService;
use App\Services\RelatorioPdfService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RelatorioComplementarController extends Controller
{
    public function __invoke(Request $requisicao, RelatoriosComplementaresService $servico)
    {
        $tipo = $requisicao->query('tipo');
        abort_unless(in_array($tipo, ['injetora', 'premiacao'], true), 404);
        $this->autorizarConsulta($requisicao, $tipo);
        $injetora = $tipo === 'injetora';
        $filtros = $this->validarFiltros($requisicao, $tipo);
        $consulta = $servico->consulta($tipo, $filtros);
        $resumo = $servico->resumo($tipo, $consulta);
        $cabecalhos = $servico->cabecalhos($tipo);
        $agruparPorDia = $injetora && empty($filtros['produto_id']) && empty($filtros['detalhes']);
        if (($filtros['formato'] ?? '') === 'csv') {
            if ($agruparPorDia) {
                $dias = (clone $consulta)->withoutEagerLoads()->reorder()
                    ->selectRaw('DATE(data_producao) as dia, SUM(quantidade) as total')
                    ->groupByRaw('DATE(data_producao)')->orderBy('dia')->get();

                return app(ExportacaoCsvService::class)->baixarLinhas(
                    $dias->map(fn ($dia) => [CarbonImmutable::parse($dia->dia)->format('d/m/Y'), (int) $dia->total]),
                    ['Data', 'Peças produzidas'],
                    ['TOTAL ('.$resumo['Dias trabalhados'].' dias trabalhados)', $resumo['Peças produzidas']],
                    'nexoflow-injetora-'.$filtros['inicio'].'-a-'.$filtros['fim'].'.csv'
                );
            }
            $rodape = $this->montarRodape($tipo, $cabecalhos, $resumo);
            $montarLinha = function ($registro) use ($servico, $tipo) {
                return $servico->linha($tipo, $registro);
            };
            $nomeArquivo = 'nexoflow-'.$tipo.'-'.$filtros['inicio'].'-a-'.$filtros['fim'].'.csv';

            return app(ExportacaoCsvService::class)->baixar($consulta, $cabecalhos, $montarLinha, $rodape, $nomeArquivo);
        }
        $pdf = ($filtros['formato'] ?? '') === 'pdf';
        $imprimir = $pdf || ($filtros['formato'] ?? '') === 'imprimir';
        $matrizInjetora = null;
        if ($injetora && !$agruparPorDia) {
            $celulas = (clone $consulta)->withoutEagerLoads()->reorder()
                ->selectRaw('DATE(data_producao) as dia, codigo_modelo, SUM(quantidade) as total')
                ->groupByRaw('DATE(data_producao)')->groupBy('codigo_modelo')->orderBy('dia')->get();
            $referencias = $celulas->pluck('codigo_modelo')->unique()->sort(SORT_NATURAL)->values();
            $dias = $celulas->groupBy('dia')->map(fn ($itens) => $itens->pluck('total', 'codigo_modelo'));
            $totaisReferencias = $celulas->groupBy('codigo_modelo')->map(fn ($itens) => (int) $itens->sum('total'));
            $matrizInjetora = compact('referencias', 'dias', 'totaisReferencias');
        }
        $totaisDiarios = $agruparPorDia
            ? (clone $consulta)->withoutEagerLoads()->reorder()
                ->selectRaw('DATE(data_producao) as dia, SUM(quantidade) as total')
                ->groupByRaw('DATE(data_producao)')->orderBy('dia')->get()
            : collect();
        $registros = $agruparPorDia ? collect() : ($imprimir ? $consulta->get() : $consulta->paginate(20)->withQueryString());
        $linhas = $registros->map(fn ($registro) => $servico->linha($tipo, $registro));
        $titulo = $injetora ? 'Relatório de produção da injetora' : 'Relatório de premiação mensal';
        $descricao = $injetora ? '' : 'Prêmios estimados das avaliações filtradas, incluindo rascunhos.';
        $resumoImpressao = collect($resumo)->map(fn ($valor, $campo) => $campo.': '.$valor)->implode(' · ');
        if ($agruparPorDia && $imprimir) {
            $cabecalhos = ['Data', 'Peças produzidas'];
            $linhas = $totaisDiarios->map(fn ($dia) => [
                \App\Support\FormatoBr::data($dia->dia),
                \App\Support\FormatoBr::numero($dia->total, 0),
            ]);
            $resumoImpressao = 'Total do período: '.\App\Support\FormatoBr::numero($resumo['Peças produzidas'], 0).' peças · Dias trabalhados: '.$resumo['Dias trabalhados'];
            $descricao = 'Total diário de todas as referências da injetora.';
        }
        $contexto = $this->descreverFiltros($filtros);
        $produtos = $injetora ? Produto::withTrashed()->orderBy('nome')->get() : collect();
        $colaboradores = $injetora ? collect() : Colaborador::withTrashed()->orderBy('nome')->get();
        $setores = $injetora ? collect() : Setor::whereRaw('LOWER(TRIM(nome)) IN (?, ?, ?)', ['produção', 'producao', 'acabamento'])->orderBy('nome')->get();

        $vista = view($imprimir ? 'relatorios.imprimir' : 'relatorios.complementar', compact('tipo', 'filtros', 'resumo', 'cabecalhos', 'registros', 'linhas', 'titulo', 'descricao', 'resumoImpressao', 'contexto', 'produtos', 'colaboradores', 'setores', 'agruparPorDia', 'totaisDiarios', 'matrizInjetora', 'pdf'));

        return $pdf
            ? app(RelatorioPdfService::class)->abrir($vista->render(), 'nexoflow-'.$tipo.'-'.$filtros['inicio'].'-a-'.$filtros['fim'].'.pdf')
            : $vista;
    }

    private function montarRodape(string $tipo, array $cabecalhos, array $resumo): array
    {
        $rodape = array_fill(0, count($cabecalhos), '');
        $rodape[0] = 'TOTAL ('.reset($resumo).' registros)';
        if ($tipo === 'injetora') {
            $rodape[2] = $resumo['Peças produzidas'];
            $rodape[3] = 'Dias trabalhados: '.$resumo['Dias trabalhados'];
        } else {
            $rodape[5] = $resumo['Total estimado (R$)'];
        }

        return $rodape;
    }

    private function validarFiltros(Request $requisicao, string $tipo): array
    {
        $injetora = $tipo === 'injetora';
        $filtros = $requisicao->validate([
            'inicio' => [$injetora ? 'nullable' : 'exclude', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'fim' => [$injetora ? 'nullable' : 'exclude', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'produto_id' => [$injetora ? 'nullable' : 'exclude', 'integer', 'exists:produtos,id'],
            'detalhes' => [$injetora ? 'nullable' : 'exclude', 'boolean'],
            'mes' => [$injetora ? 'exclude' : 'nullable', 'integer', 'between:1,12'],
            'ano' => [$injetora ? 'exclude' : 'nullable', 'integer', 'between:2000,2100'],
            'colaborador_id' => [$injetora ? 'exclude' : 'nullable', 'integer', 'exists:colaboradores,id'],
            'setor_id' => [$injetora ? 'exclude' : 'nullable', 'integer', Rule::exists('setores', 'id')->where(fn ($consulta) => $consulta->whereRaw('LOWER(TRIM(nome)) IN (?, ?, ?)', ['produção', 'producao', 'acabamento']))],
            'status' => [$injetora ? 'exclude' : 'nullable', Rule::in(['aprovado', 'rascunho'])],
            'formato' => ['nullable', Rule::in(['tela', 'csv', 'imprimir', 'pdf'])],
        ]);
        $agora = CarbonImmutable::now('America/Sao_Paulo');
        if ($injetora) {
            $filtros['inicio'] = $filtros['inicio'] ?? $agora->startOfMonth()->toDateString();
            $filtros['fim'] = $filtros['fim'] ?? $agora->endOfMonth()->toDateString();
            if ($filtros['fim'] < $filtros['inicio']) {
                throw ValidationException::withMessages(['fim' => 'A data final deve ser igual ou posterior à inicial.']);
            }
        } else {
            $filtros['mes'] = (int) ($filtros['mes'] ?? $agora->month);
            $filtros['ano'] = (int) ($filtros['ano'] ?? $agora->year);
            $inicio = CarbonImmutable::create($filtros['ano'], $filtros['mes'], 1, 0, 0, 0, 'America/Sao_Paulo');
            $filtros['inicio'] = $inicio->toDateString();
            $filtros['fim'] = $inicio->endOfMonth()->toDateString();
        }

        return $filtros;
    }

    private function descreverFiltros(array $filtros): array
    {
        $contexto = [];
        if (! empty($filtros['produto_id'])) {
            $contexto[] = 'Referência: '.Produto::withTrashed()->findOrFail($filtros['produto_id'])->nomeParaExibicao();
        }
        if (! empty($filtros['colaborador_id'])) {
            $contexto[] = 'Colaborador: '.Colaborador::withTrashed()->findOrFail($filtros['colaborador_id'])->nome;
        }
        if (! empty($filtros['setor_id'])) {
            $contexto[] = 'Setor atual: '.Setor::findOrFail($filtros['setor_id'])->nome;
        }
        if (! empty($filtros['status'])) {
            $contexto[] = 'Situação: '.$filtros['status'];
        }

        return $contexto;
    }

    private function autorizarConsulta(Request $requisicao, string $tipo): void
    {
        $usuario = $requisicao->user();
        if ($tipo === 'injetora') {
            abort_unless($usuario->podeRegistrarInjetora(), 403);

            return;
        }
        $podeConsultar = $usuario->ativo && in_array($usuario->perfil, ['gerente', 'lider'], true);
        abort_unless($podeConsultar, 403);
    }
}
