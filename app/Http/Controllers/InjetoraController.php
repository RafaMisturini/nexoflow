<?php

namespace App\Http\Controllers;

use App\Models\DesempenhoHistorico;
use App\Models\ProducaoInjetora;
use App\Models\Produto;
use App\Models\User;
use App\Services\DesempenhoService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InjetoraController extends Controller
{
    private function acesso(): void
    {
        abort_unless(auth()->user()?->podeRegistrarInjetora(), 403);
    }

    private function hoje(): string
    {
        return CarbonImmutable::now('America/Sao_Paulo')->toDateString();
    }

    public function index(Request $request)
    {
        $this->acesso();
        $f = $request->validate(['inicio' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.$this->hoje()], 'fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.$this->hoje(), ...($request->filled('inicio') ? ['after_or_equal:inicio'] : [])], 'produto_id' => ['nullable', 'integer', 'exists:produtos,id'], 'data' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.$this->hoje()], 'dia' => ['nullable', 'integer', 'between:1,31'], 'mes' => ['nullable', 'integer', 'between:1,12'], 'ano' => ['nullable', 'integer', 'between:2000,2100']]);
        $f['ano'] = $f['ano'] ?? CarbonImmutable::now('America/Sao_Paulo')->year;
        if (! $request->filled('inicio') && ! $request->filled('fim') && ! $request->filled('data')
            && ! $request->filled('mes') && ! $request->filled('ano') && ! $request->filled('dia')) {
            $f['inicio'] = CarbonImmutable::now('America/Sao_Paulo')->subDays(29)->toDateString();
            $f['fim'] = $this->hoje();
        }
        if (! empty($f['data'])) {
            $dataSelecionada = CarbonImmutable::parse($f['data']);
            $f['dia'] = $dataSelecionada->day;
            $f['mes'] = $dataSelecionada->month;
            $f['ano'] = $dataSelecionada->year;
        } elseif (! empty($f['dia']) && ! empty($f['mes']) && ! empty($f['ano']) && checkdate((int) $f['mes'], (int) $f['dia'], (int) $f['ano'])) {
            $f['data'] = sprintf('%04d-%02d-%02d', $f['ano'], $f['mes'], $f['dia']);
        }
        $q = ProducaoInjetora::query()
            ->when($f['produto_id'] ?? null, fn ($consulta, $produto) => $consulta->where('produto_id', $produto));
        if (! empty($f['data'])) {
            $q->whereDate('data_producao', $f['data']);
        } elseif (! empty($f['inicio']) || ! empty($f['fim'])) {
            $q->when($f['inicio'] ?? null, fn ($consulta, $data) => $consulta->whereDate('data_producao', '>=', $data))
                ->when($f['fim'] ?? null, fn ($consulta, $data) => $consulta->whereDate('data_producao', '<=', $data));
        } else {
            $q->when($f['dia'] ?? null, fn ($consulta, $dia) => $consulta->whereDay('data_producao', $dia))
                ->when($f['mes'] ?? null, fn ($consulta, $mes) => $consulta->whereMonth('data_producao', $mes))
                ->when($f['ano'] ?? null, fn ($consulta, $ano) => $consulta->whereYear('data_producao', $ano));
        }
        $total = (clone $q)->sum('quantidade');
        $resumoDiario = (clone $q)->selectRaw('DATE(data_producao) as data, SUM(quantidade) as quantidade, COUNT(DISTINCT CASE WHEN quantidade > 0 THEN produto_id END) as modelos')
            ->groupByRaw('DATE(data_producao)')->orderBy('data')->get();
        $diasComLancamento = $resumoDiario->count();
        $mediaDiaria = $diasComLancamento ? $total / $diasComLancamento : 0;
        $modelosComProducao = (clone $q)->where('quantidade', '>', 0)->distinct()->count('produto_id');
        $registros = $q->with('usuario')->orderBy('data_producao')->orderBy('codigo_modelo')->paginate(20)->withQueryString();
        $produtos = Produto::orderBy('codigo')->get();
        $gerente = auth()->user()->perfil === 'gerente';
        $acessos = $gerente ? DesempenhoHistorico::with('usuario')->where('tipo', 'injetora_permissao')->latest('id')->paginate(10, ['*'], 'acessos_page')->withQueryString() : null;

        return view('injetora.index', compact('registros', 'total', 'produtos', 'f', 'acessos', 'resumoDiario', 'diasComLancamento', 'mediaDiaria', 'modelosComProducao'));
    }

    public function destroy(Request $request, ProducaoInjetora $registro)
    {
        abort_unless($request->user()?->ativo && $request->user()->perfil === 'gerente', 403);
        $dados = $request->validate(['versao' => ['required', 'string']]);
        app(\App\Services\ExclusaoProducaoService::class)->excluir($registro, $request->user(), $dados);

        return redirect()->route('injetora.index', ['data' => $registro->data_producao->toDateString()])
            ->with('success', 'Lançamento excluído definitivamente.')->with('acao', 'exclusao');
    }

    public function autorizar(Request $request)
    {
        abort_unless($request->user()?->ativo && $request->user()->perfil === 'gerente', 403);

        // Mantém os links antigos e aplica a regra atual de autorização.
        return redirect()->route('injetora.index')->with('error', 'O acesso agora é automático para gerentes ativos e líderes ativos vinculados ao setor Produção. Ajuste o cadastro do colaborador.');
    }

    public function show(ProducaoInjetora $registro)
    {
        $this->acesso();
        abort_unless(auth()->user()->can('gerenciar-desempenho'), 403);
        $registro->load('usuario');
        $historicos = DesempenhoHistorico::with('usuario')->where('tipo', 'injetora')->where('registro_id', $registro->id)->latest('id')->paginate(10);

        return view('injetora.show', compact('registro', 'historicos'));
    }

    public function form(Request $request, ?ProducaoInjetora $registro = null)
    {
        $this->acesso();
        if ($registro?->exists) {
            abort_unless($registro->usuario_id === auth()->id(), 403);
        }
        $registro ??= new ProducaoInjetora(['data_producao' => $this->hoje()]);
        $produtos = Produto::where('ativo', true)->orderBy('codigo')->get();
        $versao = $registro->exists ? app(DesempenhoService::class)->versao($registro, 'injetora') : null;
        $historicos = $registro->exists && auth()->user()->can('gerenciar-desempenho')
            ? DesempenhoHistorico::with('usuario')->where('tipo', 'injetora')->where('registro_id', $registro->id)->orderByDesc('id')->get()
            : collect();
        $hoje = $this->hoje();

        if (! $registro->exists) {
            $request->validate(['data_producao' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.$hoje]], $this->mensagens());
            $dataSelecionada = $request->old('data_producao', $request->query('data_producao', $hoje));
            if (! is_string($dataSelecionada)) {
                $dataSelecionada = $hoje;
            }
            $dataValida = Validator::make(['data' => $dataSelecionada], ['data' => ['required', 'date_format:Y-m-d']])->passes();
            $registrosDia = $dataValida ? ProducaoInjetora::with('usuario')->whereDate('data_producao', $dataSelecionada)->get()->keyBy('produto_id') : collect();

            return view('injetora.lote', compact('produtos', 'hoje', 'dataSelecionada', 'registrosDia'));
        }

        return view('injetora.form', compact('registro', 'produtos', 'versao', 'historicos', 'hoje'));
    }

    public function salvar(Request $request, ?ProducaoInjetora $registro = null)
    {
        $this->acesso();
        if (! $registro?->exists && $request->has('quantidades')) {
            return $this->salvarLote($request);
        }
        $edicao = (bool) $registro?->exists;
        if ($edicao) {
            abort_unless($registro->usuario_id === $request->user()->id, 403);
        }
        $d = $request->validate([
            'produto_id' => [$edicao ? 'exclude' : 'required', 'integer', Rule::exists('produtos', 'id')->where('ativo', true)],
            'data_producao' => [$edicao ? 'exclude' : 'required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.$this->hoje()],
            'quantidade' => ['required', 'integer', 'between:0,4294967295'],
            'versao' => [$edicao ? 'required' : 'nullable', 'string'],
            'justificativa' => [$edicao ? 'required' : 'nullable', 'string', 'min:10', 'max:500']], $this->mensagens());
        DB::transaction(function () use ($request, $d, $edicao, $registro) {
            $u = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($u->podeRegistrarInjetora(), 403);
            $audit = app(DesempenhoService::class);
            if ($edicao) {
                $r = ProducaoInjetora::lockForUpdate()->findOrFail($registro->id);
                abort_unless($r->usuario_id === $u->id, 403);
                $audit->conferirVersao($r, 'injetora', $d['versao']);
                $antes = $r->toArray();
            } else {
                $produto = Produto::lockForUpdate()->findOrFail($d['produto_id']);
                if (! $produto->ativo) {
                    throw ValidationException::withMessages(['produto_id' => 'Selecione um modelo ativo.']);
                }
                if (ProducaoInjetora::where('produto_id', $produto->id)->whereDate('data_producao', $d['data_producao'])->exists()) {
                    throw ValidationException::withMessages(['produto_id' => 'Já existe registro deste modelo neste dia. Corrija o total existente.']);
                }
                $r = new ProducaoInjetora(['produto_id' => $produto->id, 'codigo_modelo' => $produto->codigo, 'descricao_modelo' => $produto->nome ?? '', 'usuario_id' => $u->id, 'data_producao' => $d['data_producao']]);
                $antes = null;
            }
            $r->quantidade = $d['quantidade'];
            if ($edicao && ! $r->isDirty('quantidade')) {
                throw ValidationException::withMessages(['quantidade' => 'Informe um total diferente para registrar a correção.']);
            }
            $r->save();
            $audit->historico('injetora', $r, $u, $d['justificativa'] ?? 'Registro diário de produção da injetora', $antes);
        });

        return redirect()->route('injetora.index')->with('success', 'Produção da injetora registrada com histórico.');
    }

    private function salvarLote(Request $request)
    {
        $dados = $request->validate([
            'data_producao' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.$this->hoje()],
            'quantidades' => ['required', 'array'],
            'quantidades.*' => ['nullable', 'integer', 'between:0,4294967295'],
        ], [...$this->mensagens(),
            'quantidades.*.integer' => 'Cada quantidade deve ser um número inteiro.',
            'quantidades.*.between' => 'Cada quantidade deve estar entre zero e 4.294.967.295 peças.',
        ]);
        $linhas = array_filter($dados['quantidades'], fn ($quantidade) => $quantidade !== null && $quantidade !== '');
        if (! $linhas) {
            throw ValidationException::withMessages(['quantidades' => 'Preencha a quantidade de pelo menos um modelo. Campos vazios são ignorados; zero é um lançamento válido.']);
        }
        foreach (array_keys($linhas) as $id) {
            if (! ctype_digit((string) $id) || (int) $id < 1) {
                throw ValidationException::withMessages(['quantidades' => 'A tabela contém um modelo inválido. Reabra o cadastro.']);
            }
        }
        ksort($linhas, SORT_NUMERIC);

        DB::transaction(function () use ($request, $dados, $linhas) {
            $usuario = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($usuario->podeRegistrarInjetora(), 403);
            // Bloqueia os produtos na mesma ordem em todos os lotes, inclusive nos simultâneos.
            $produtos = Produto::whereIn('id', array_keys($linhas))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $existentes = ProducaoInjetora::whereIn('produto_id', array_keys($linhas))->whereDate('data_producao', $dados['data_producao'])->pluck('produto_id')->all();
            $erros = [];
            foreach ($linhas as $id => $quantidade) {
                $produto = $produtos->get($id);
                if (! $produto || ! $produto->ativo) {
                    $erros['quantidades.'.$id] = 'Este modelo não existe ou está inativo. Atualize a tabela.';
                } elseif (in_array((int) $id, array_map('intval', $existentes), true)) {
                    $erros['quantidades.'.$id] = 'O modelo '.$produto->codigo.' já possui total nesta data. Use Corrigir total; nenhum item deste envio foi salvo.';
                }
            }
            if ($erros) {
                throw ValidationException::withMessages($erros);
            }
            foreach ($linhas as $id => $quantidade) {
                $produto = $produtos->get($id);
                $registro = ProducaoInjetora::create([
                    'produto_id' => $produto->id, 'usuario_id' => $usuario->id,
                    'codigo_modelo' => $produto->codigo, 'descricao_modelo' => $produto->nome ?? '',
                    'data_producao' => $dados['data_producao'], 'quantidade' => $quantidade,
                ]);
                app(DesempenhoService::class)->historico('injetora', $registro, $usuario, 'Registro diário pela tabela de modelos da injetora', null);
            }
        });

        if ($request->user()->perfil === 'lider') {
            return redirect()->route('injetora.create', ['data_producao' => $dados['data_producao']])
                ->with('success', 'Produção salva para '.\App\Support\FormatoBr::data($dados['data_producao']).'.');
        }

        return redirect()->route('injetora.index', [
            'dia' => (int) substr($dados['data_producao'], 8, 2),
            'mes' => (int) substr($dados['data_producao'], 5, 2),
            'ano' => (int) substr($dados['data_producao'], 0, 4),
        ])->with('success', count($linhas).' modelo(s) registrado(s) com histórico. Campos vazios não foram lançados.');
    }

    private function mensagens(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'quantidade.between' => 'A quantidade deve estar entre zero e 4.294.967.295 peças.',
            'data_producao.date_format' => 'Informe uma data de produção válida.',
            'data_producao.before_or_equal' => 'A data da produção não pode estar no futuro (America/Sao_Paulo).',
            'data_producao.after_or_equal' => 'Informe uma data a partir de 01/01/2000.',
            'produto_id.exists' => 'Selecione um modelo ativo cadastrado em Produtos.',
            'justificativa.min' => 'A justificativa deve ter ao menos 10 caracteres.',
            'justificativa.max' => 'A justificativa deve ter no máximo 500 caracteres.',
        ];
    }
}
