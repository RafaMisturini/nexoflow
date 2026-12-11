<?php

namespace App\Http\Controllers;

use App\Models\Colaborador;
use App\Models\Perda;
use App\Models\Producao;
use App\Models\Produto;
use App\Models\Setor;
use App\Services\ExportacaoCsvService;
use App\Services\RelatoriosComplementaresService;
use App\Services\RelatorioService;
use App\Services\RelatorioPdfService;
use App\Support\TipoProduto;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RelatorioController extends Controller
{
    public function __invoke(Request $requisicao, RelatorioService $servico)
    {
        $tipo = $requisicao->validate(['tipo' => ['nullable', Rule::in(['producao', 'perdas', 'injetora', 'premiacao', 'comparativo'])]])['tipo'] ?? 'producao';
        if ($tipo === 'comparativo') {
            return app(ComparativoProducaoController::class)($requisicao);
        }
        if (in_array($tipo, ['injetora', 'premiacao'], true)) {
            return app(RelatorioComplementarController::class)($requisicao, app(RelatoriosComplementaresService::class));
        }
        Gate::authorize('viewAny', $tipo === 'perdas' ? Perda::class : Producao::class);
        $filtros = $this->validarFiltros($requisicao, $tipo);
        $consulta = $servico->consulta($tipo, $filtros, $requisicao->user());
        $motivosFrequentes = $referenciasComPerdas = collect();
        if ($tipo === 'perdas') {
            $motivosFrequentes = (clone $consulta)->withoutEagerLoads()->select('motivo')
                ->selectRaw('COUNT(*) as ocorrencias, SUM(quantidade) as pecas')
                ->groupBy('motivo')->orderByDesc('ocorrencias')->orderByDesc('pecas')->orderBy('motivo')->limit(5)->get();
            $referenciasComPerdas = (clone $consulta)->withoutEagerLoads()->with('produto')->select('produto_id')
                ->selectRaw('SUM(quantidade) as pecas')->groupBy('produto_id')
                ->orderByDesc('pecas')->orderBy('produto_id')->limit(5)->get();
        }
        $totais = (clone $consulta)->selectRaw('COUNT(*) as registros, COALESCE(SUM(quantidade), 0) as quantidade'.($tipo === 'perdas' ? ', COALESCE(SUM(valor_total), 0) as prejuizo' : ''))->first();
        $resumido = $tipo === 'producao' && ($filtros['visao'] ?? 'resumo') === 'resumo';
        $matrizAcabamento = $tipo === 'producao'
            ? ($resumido ? $servico->matrizAcabamento($consulta) : $servico->matrizDetalhadaAcabamento($consulta))
            : null;
        if ($resumido) {
            $consulta->setEagerLoads([])->with('colaborador')->select('colaborador_id')
                ->selectRaw("SUM(CASE WHEN tipo_produto = 'cuba' THEN quantidade ELSE 0 END) as cubas, SUM(CASE WHEN tipo_produto = 'tampo' THEN quantidade ELSE 0 END) as tampos, SUM(quantidade) as total_pecas")
                ->groupBy('colaborador_id')->orderBy(Colaborador::withTrashed()->select('nome')->whereColumn('colaboradores.id', 'producoes.colaborador_id'));
        } else {
            $consulta->orderBy($tipo === 'perdas' ? 'data_perda' : 'data_producao')->orderBy('id');
        }
        $cabecalhos = $servico->cabecalhos($tipo);
        if ($resumido) $cabecalhos = ['Colaborador', 'Cubas', 'Tampos', 'Total de peças'];
        $montarLinha = fn ($registro) => $resumido
            ? [$registro->colaborador?->nome, (int) $registro->cubas, (int) $registro->tampos, (int) $registro->total_pecas]
            : $servico->linha($tipo, $registro);
        if (($filtros['formato'] ?? '') === 'csv') {
            if ($resumido) {
                $linhasCsv = $matrizAcabamento['pessoas']->map(function ($nome, $id) use ($matrizAcabamento) {
                    $indicador = $matrizAcabamento['indicadores'][$id];
                    return [$nome, $indicador['pecas'],
                        $indicador['dias'] === null ? 'Não informado' : number_format($indicador['dias'], 1, ',', ''),
                        $indicador['media'] === null ? 'Não disponível' : number_format($indicador['media'], 2, ',', '')];
                });
                return app(ExportacaoCsvService::class)->baixarLinhas($linhasCsv,
                    ['Colaborador', 'Total de peças', 'Dias trabalhados', 'Média (peças/dia)'],
                    ['TOTAL', (int) $totais->quantidade, '', ''],
                    'nexoflow-producao-'.$filtros['inicio'].'-a-'.$filtros['fim'].'.csv');
            }
            $rodape = $resumido ? ['TOTAL', '', '', $totais->quantidade] : $this->montarRodape($tipo, $cabecalhos, $totais);
            $nomeArquivo = 'nexoflow-'.$tipo.'-'.$filtros['inicio'].'-a-'.$filtros['fim'].'.csv';

            return app(ExportacaoCsvService::class)->baixar($consulta, $cabecalhos, $montarLinha, $rodape, $nomeArquivo);
        }
        $pdf = ($filtros['formato'] ?? '') === 'pdf';
        $imprimir = $pdf || ($filtros['formato'] ?? '') === 'imprimir';
        $registros = $imprimir ? $consulta->get() : $consulta->paginate($tipo === 'producao' ? 15 : 20)->withQueryString();
        $linhas = $registros->map($montarLinha);
        $titulo = $tipo === 'perdas' ? 'Relatório de perdas' : 'Relatório de produção do acabamento';
        $setores = Setor::orderBy('nome')->get();
        $produtos = $tipo === 'perdas' ? Produto::withTrashed()->orderBy('nome')->get() : collect();
        $colaboradores = $tipo === 'producao' ? Colaborador::withTrashed()->whereHas('setor', fn ($setor) => $setor->whereRaw('LOWER(TRIM(nome)) = ?', ['acabamento']))->when($requisicao->user()->perfil === 'embalador', fn ($consultaFiltrada) => $consultaFiltrada->whereHas('producoes', fn ($producao) => $producao->where('usuario_id', $requisicao->user()->id)))->orderBy('nome')->get() : collect();
        $contexto = $this->descreverFiltros($filtros);

        $vista = view($imprimir ? 'relatorios.imprimir' : 'relatorios.index', compact('tipo', 'filtros', 'totais', 'cabecalhos', 'registros', 'linhas', 'titulo', 'setores', 'produtos', 'colaboradores', 'contexto', 'resumido', 'matrizAcabamento', 'motivosFrequentes', 'referenciasComPerdas', 'pdf'));

        return $pdf
            ? app(RelatorioPdfService::class)->abrir($vista->render(), 'nexoflow-'.$tipo.'-'.$filtros['inicio'].'-a-'.$filtros['fim'].'.pdf')
            : $vista;
    }

    private function montarRodape(string $tipo, array $cabecalhos, $totais): array
    {
        $rodape = array_fill(0, count($cabecalhos), '');
        $rodape[0] = 'TOTAL ('.$totais->registros.' registros)';
        $rodape[3] = $totais->quantidade;
        if ($tipo === 'perdas') {
            $rodape[5] = number_format($totais->prejuizo, 2, ',', '');
        }

        return $rodape;
    }

    private function validarFiltros(Request $requisicao, string $tipo): array
    {
        $filtros = $requisicao->validate([
            'inicio' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'setor_id' => [$tipo === 'perdas' ? 'nullable' : 'exclude', 'integer', 'exists:setores,id'],
            'produto_id' => [$tipo === 'perdas' ? 'nullable' : 'exclude', 'integer', 'exists:produtos,id'],
            'colaborador_id' => [$tipo === 'producao' ? 'nullable' : 'exclude', 'integer', 'exists:colaboradores,id'],
            'tipo_produto' => [$tipo === 'producao' ? 'nullable' : 'exclude', Rule::in(['cuba', 'tampo'])],
            'formato' => ['nullable', Rule::in(['tela', 'csv', 'imprimir', 'pdf'])],
            'visao' => [$tipo === 'producao' ? 'nullable' : 'exclude', Rule::in(['resumo', 'detalhado'])],
        ]);
        $agora = CarbonImmutable::now('America/Sao_Paulo');
        $filtros['inicio'] = $filtros['inicio'] ?? $agora->startOfMonth()->toDateString();
        $filtros['fim'] = $filtros['fim'] ?? $agora->endOfMonth()->toDateString();
        if ($filtros['fim'] < $filtros['inicio']) {
            throw ValidationException::withMessages(['fim' => 'A data final deve ser igual ou posterior à inicial.']);
        }

        return $filtros;
    }

    private function descreverFiltros(array $filtros): array
    {
        $contexto = [];
        if (! empty($filtros['setor_id'])) {
            $contexto[] = 'Setor: '.Setor::findOrFail($filtros['setor_id'])->nome;
        }
        if (! empty($filtros['produto_id'])) {
            $contexto[] = 'Referência: '.Produto::withTrashed()->findOrFail($filtros['produto_id'])->nomeParaExibicao();
        }
        if (! empty($filtros['colaborador_id'])) {
            $contexto[] = 'Colaborador: '.Colaborador::withTrashed()->findOrFail($filtros['colaborador_id'])->nome;
        }
        if (! empty($filtros['tipo_produto'])) {
            $contexto[] = 'Tipo: '.TipoProduto::rotulo($filtros['tipo_produto']);
        }

        return $contexto;
    }
}
