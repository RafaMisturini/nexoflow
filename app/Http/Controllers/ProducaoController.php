<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProducaoRequest;
use App\Models\Colaborador;
use App\Models\Producao;
use App\Models\DesempenhoHistorico;
use App\Services\DesempenhoService;
use App\Support\TipoProduto;
use App\Services\PremiacaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProducaoController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Producao::class);

        $filtros = $request->validate(['data' => ['nullable', 'date_format:Y-m-d']]);
        $gerente = $request->user()->perfil === 'gerente';
        if ($gerente) {
            $hoje = now('America/Sao_Paulo')->toDateString();
            $filtros += $request->validate([
                'inicio' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$hoje],
                'fim' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$hoje],
                'colaborador_id' => ['nullable', 'integer', 'exists:colaboradores,id'],
            ]);
            $filtros['inicio'] = $filtros['inicio'] ?? $filtros['data'] ?? now('America/Sao_Paulo')->subDays(29)->toDateString();
            $filtros['fim'] = $filtros['fim'] ?? $filtros['data'] ?? $hoje;
            if ($filtros['fim'] < $filtros['inicio']) {
                throw ValidationException::withMessages(['fim' => 'A data final deve ser igual ou posterior à data inicial.']);
            }
        }
        $producoes = Producao::with(['colaborador.setor', 'usuario'])
            ->when($request->user()->perfil === 'embalador', fn ($query) => $query
                ->where('usuario_id', $request->user()->id))
            ->when(!$gerente && ($filtros['data'] ?? null), fn ($consulta) => $consulta->whereDate('data_producao', $filtros['data']))
            ->when($gerente, fn ($consulta) => $consulta->whereDate('data_producao', '>=', $filtros['inicio'])->whereDate('data_producao', '<=', $filtros['fim']))
            ->when($gerente && ($filtros['colaborador_id'] ?? null), fn ($consulta) => $consulta->where('colaborador_id', $filtros['colaborador_id']))
            ->orderByDesc('data_producao')->orderByDesc('id')->paginate(15)->withQueryString();

        $colaboradores = $gerente
            ? Colaborador::withTrashed()->whereHas('producoes')->orderBy('nome')->get()
            : collect();

        return view('producoes.index', compact('producoes', 'filtros', 'gerente', 'colaboradores'));
    }

    public function create(): View
    {
        Gate::authorize('create', Producao::class);

        $producao = new Producao(['data_producao' => now('America/Sao_Paulo')->toDateString()]);
        $colaboradores = Colaborador::with('setor')->where('ativo', true)
            ->whereHas('setor', fn ($setor) => $setor->whereRaw('LOWER(TRIM(nome)) = ?', ['acabamento']))
            ->orderBy('nome')->get();

        return view('producoes.formulario', compact('producao', 'colaboradores'));
    }

    public function store(ProducaoRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            Colaborador::lockForUpdate()->findOrFail($request->validated('colaborador_id'));
            app(PremiacaoService::class)->conferirProducoes($request->validated());
            Producao::create([...$request->validated(), 'usuario_id' => $request->user()->id]);
        });

        return redirect()->route('producoes.index')->with('success', 'Produção registrada com sucesso!');
    }

    public function edit(Producao $producao): View
    {
        Gate::authorize('update', $producao);

        $producao->load('usuario');
        $colaboradores = Colaborador::withTrashed()->with('setor')
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query->where('ativo', true)
                    ->whereHas('setor', fn ($setor) => $setor->whereRaw('LOWER(TRIM(nome)) = ?', ['acabamento'])))
                ->orWhere('id', $producao->colaborador_id))
            ->orderBy('nome')->get();

        $versao = app(DesempenhoService::class)->versao($producao, 'producao_correcao');
        $historicos = auth()->user()->can('gerenciar-desempenho')
            ? DesempenhoHistorico::with('usuario')->where('tipo', 'producao_correcao')
                ->where('registro_id', $producao->id)->orderByDesc('id')->paginate(10)
            : collect();

        return view('producoes.formulario', compact('producao', 'colaboradores', 'versao', 'historicos'));
    }

    public function destroy(Request $request, Producao $producao): RedirectResponse
    {
        Gate::authorize('delete', $producao);
        $dados = $request->validate(['versao' => ['required', 'string']]);
        app(\App\Services\ExclusaoProducaoService::class)->excluir($producao, $request->user(), $dados);

        return redirect()->route('producoes.index')->with('success', 'Lançamento excluído definitivamente.')->with('acao', 'exclusao');
    }

    public function update(ProducaoRequest $request, Producao $producao): RedirectResponse
    {
        DB::transaction(function () use ($request, $producao) {
            Colaborador::whereIn('id', [$producao->colaborador_id, $request->validated('colaborador_id')])->orderBy('id')->lockForUpdate()->get();
            $registro = Producao::lockForUpdate()->findOrFail($producao->id);
            if ($registro->colaborador_id !== $producao->colaborador_id) {
                throw ValidationException::withMessages(['colaborador_id' => 'Produção alterada. Reabra o registro.']);
            }
            Gate::authorize('update', $registro);
            app(DesempenhoService::class)->conferirVersao($registro, 'producao_correcao', $request->validated('versao'));
            $dados = $request->safe()->only(['colaborador_id', 'tipo_produto', 'quantidade', 'data_producao', 'dias_equivalentes']);
            app(PremiacaoService::class)->conferirProducoes($dados, $registro);
            $registro->fill($dados);
            $campos = ['colaborador_id' => 'Colaborador', 'tipo_produto' => 'Tipo de peça',
                'quantidade' => 'Quantidade', 'data_producao' => 'Data da produção', 'dias_equivalentes' => 'Dias trabalhados'];
            $alteracoes = [];
            foreach (array_keys($registro->getDirty()) as $campo) {
                $valor = match ($campo) {
                    'colaborador_id' => Colaborador::findOrFail($registro->colaborador_id)->nome,
                    'tipo_produto' => TipoProduto::rotulo($registro->tipo_produto),
                    'data_producao' => $registro->data_producao->format('d/m/Y'),
                    'dias_equivalentes' => $registro->dias_equivalentes === null ? 'Não informado' : number_format((float) $registro->dias_equivalentes, 1, ',', '.'),
                    default => $registro->getAttribute($campo) ?? 'Não informado',
                };
                $alteracoes[] = $campos[$campo].': '.$valor;
            }
            if ($alteracoes) {
                $registro->save();
                DesempenhoHistorico::create([
                    'tipo' => 'producao_correcao', 'registro_id' => $registro->id, 'usuario_id' => $request->user()->id,
                    'justificativa' => $request->validated('justificativa'), 'antes' => null,
                    'depois' => ['resumo' => implode('. ', $alteracoes).'.', 'alteracoes' => $alteracoes],
                ]);
            }
        });

        return redirect()->route('producoes.index')->with('success', 'Produção atualizada com sucesso!');
    }
}
