<?php

namespace App\Http\Controllers;

use App\Models\Colaborador;
use App\Models\MetaSetor;
use App\Models\Setor;
use App\Services\PremiacaoService;
use App\Models\Perda;
use App\Models\Producao;
use App\Models\ProducaoInjetora;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $requisicao): View
    {
        $filtros = $requisicao->validate([
            'visao' => ['nullable', Rule::in(['dia', 'mes'])],
            'mes' => ['nullable', 'integer', 'between:1,12'],
            'ano' => ['nullable', 'integer', 'between:2000,2100'],
            'tipo_produto' => ['nullable', Rule::in(['cuba', 'tampo'])],
        ]);
        $agora = CarbonImmutable::now('America/Sao_Paulo');
        $mes = (int) ($filtros['mes'] ?? $agora->month);
        $ano = (int) ($filtros['ano'] ?? $agora->year);
        $tipoProduto = $filtros['tipo_produto'] ?? null;
        $inicio = CarbonImmutable::create($ano, $mes, 1, 0, 0, 0, 'America/Sao_Paulo');
        $fim = $inicio->endOfMonth()->startOfDay();
        $usuario = $requisicao->user();

        if ($usuario->ativo && $usuario->perfil === 'embalador') {
            $hoje = $agora->toDateString();
            $lancamentos = Producao::with('colaborador')->where('usuario_id', $usuario->id)
                ->whereDate('data_producao', $hoje)->orderByDesc('id')->get();
            $resumo = $lancamentos->groupBy('tipo_produto')->map(fn ($itens) => $itens->sum('quantidade'));

            return view('dashboard-embalador', compact('hoje', 'lancamentos', 'resumo'));
        }

        $podeProducao = $usuario->can('viewAny', Producao::class);
        $podePerdas = $usuario->can('viewAny', Perda::class);
        $podeInjetora = $usuario->podeRegistrarInjetora();
        $podeGestao = $usuario->can('gerenciar-desempenho');

        $visao = $podeGestao
            ? ($filtros['visao'] ?? ($requisicao->filled('mes') || $requisicao->filled('ano') ? 'mes' : 'dia'))
            : 'mes';
        if ($visao === 'dia') {
            $inicio = $agora->startOfDay();
            $fim = $inicio;
            $mes = $agora->month;
            $ano = $agora->year;
        }

        $consultaPermitida = $this->consultarProducaoPermitida($usuario);
        $consultaMensal = $this->filtrarProducaoMensal(clone $consultaPermitida, $inicio, $fim, $tipoProduto);
        $producaoHoje = (clone $consultaPermitida)->whereDate('data_producao', $agora->toDateString())->sum('quantidade');
        $producaoMes = (clone $consultaMensal)->sum('quantidade');
        $dias = $this->montarProducaoDiaria(clone $consultaMensal, $inicio, $fim);

        $injetoraMes = null;
        if ($podeInjetora) {
            $injetoraMes = ProducaoInjetora::whereDate('data_producao', '>=', $inicio->toDateString())
                ->whereDate('data_producao', '<=', $fim->toDateString())->sum('quantidade');
        }
        $perdas = null;
        if ($podePerdas) {
            $perdas = Perda::whereDate('data_perda', '>=', $inicio->toDateString())
                ->whereDate('data_perda', '<=', $fim->toDateString())
                ->selectRaw('COALESCE(SUM(quantidade),0) as quantidade, COALESCE(SUM(valor_total),0) as prejuizo')->first();
        }
        $colaboradoresAtivos = null;
        $maioresProducoes = collect();
        $metaInjetora = null;
        if ($podeGestao) {
            $colaboradoresAtivos = Colaborador::where('ativo', true)->count();
            $maioresProducoes = $this->buscarMaioresProducoes(clone $consultaMensal);
            $setorProducao = Setor::all()->first(fn ($setor) => MetaSetor::usaMetaColetiva($setor, $inicio->toDateString()));
            if ($setorProducao) {
                $metaInjetora = app(PremiacaoService::class)->calcularMetaInjetora($inicio, $fim, $setorProducao->id, detalharDias: true);
            }
        }

        $comparativo = null;
        if ($podeGestao) {
            $acabadas = Producao::whereHas('colaborador.setor', fn ($setor) => $setor->whereRaw('LOWER(TRIM(nome)) = ?', ['acabamento']))
                ->whereBetween('data_producao', [$inicio->toDateString(), $fim->toDateString()]);
            $temAcabamento = (clone $acabadas)->exists();
            $temInjetora = ProducaoInjetora::whereBetween('data_producao', [$inicio->toDateString(), $fim->toDateString()])->exists();
            $comparativo = [
                'injetadas' => $injetoraMes,
                'acabadas' => (clone $acabadas)->sum('quantidade'),
                'avariadas' => (int) $perdas->quantidade,
                'conferido' => $temAcabamento && $temInjetora,
            ];
        }

        $dados = compact('visao', 'comparativo', 'mes', 'ano', 'inicio', 'fim', 'tipoProduto', 'podeProducao', 'podePerdas', 'podeInjetora', 'podeGestao', 'producaoHoje', 'producaoMes', 'injetoraMes', 'perdas', 'colaboradoresAtivos', 'dias');
        // A chave existente da tela é mantida para não alterar seu contrato.
        $dados['top'] = $maioresProducoes;
        $dados['metaInjetora'] = $metaInjetora;

        return view('dashboard', $dados);
    }

    private function consultarProducaoPermitida(User $usuario): Builder
    {
        $consulta = Producao::query();
        if (! $usuario->can('viewAny', Producao::class)) {
            return $consulta->whereRaw('1=0');
        }
        if ($usuario->perfil === 'embalador') {
            $consulta->where('usuario_id', $usuario->id);
        }

        return $consulta;
    }

    private function filtrarProducaoMensal(Builder $consulta, CarbonImmutable $inicio, CarbonImmutable $fim, ?string $tipoProduto): Builder
    {
        $consulta->whereDate('data_producao', '>=', $inicio->toDateString())
            ->whereDate('data_producao', '<=', $fim->toDateString());
        if ($tipoProduto !== null) {
            $consulta->where('tipo_produto', $tipoProduto);
        }

        return $consulta;
    }

    private function montarProducaoDiaria(Builder $consulta, CarbonImmutable $inicio, CarbonImmutable $fim): Collection
    {
        $totaisPorDia = $consulta->selectRaw('DATE(data_producao) as dia, SUM(quantidade) as quantidade')
            ->groupByRaw('DATE(data_producao)')->get()->keyBy('dia');
        $dias = collect();
        for ($data = $inicio; $data->lte($fim); $data = $data->addDay()) {
            $registro = $totaisPorDia->get($data->toDateString());
            $dias->push(['data' => $data, 'quantidade' => (int) ($registro?->quantidade ?? 0)]);
        }

        return $dias;
    }

    private function buscarMaioresProducoes(Builder $consulta): Collection
    {
        $totais = $consulta->select('colaborador_id')->selectRaw('SUM(quantidade) as total_produzido')->groupBy('colaborador_id');
        $colaboradores = Colaborador::joinSub($totais, 'resumo', function ($juncao) {
            $juncao->on('colaboradores.id', '=', 'resumo.colaborador_id');
        })->select('colaboradores.*', 'resumo.total_produzido')
            ->orderByDesc('resumo.total_produzido')->orderBy('colaboradores.id')->limit(5)->get();
        $posicao = 0;
        $quantidadeAnterior = null;
        foreach ($colaboradores as $indice => $colaborador) {
            if ($quantidadeAnterior !== (int) $colaborador->total_produzido) {
                $posicao = $indice + 1;
            }
            $colaborador->posicao = $posicao;
            $quantidadeAnterior = (int) $colaborador->total_produzido;
        }

        return $colaboradores;
    }

}
