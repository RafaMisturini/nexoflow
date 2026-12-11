<?php

namespace App\Http\Controllers;

use App\Http\Requests\PerdaRequest;
use App\Models\Perda;
use App\Models\Produto;
use App\Models\Setor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PerdaController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('listar', Perda::class);
        $filtros = $request->validate([
            'inicio' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.now('America/Sao_Paulo')->toDateString()],
            'fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.now('America/Sao_Paulo')->toDateString(), ...($request->filled('inicio') ? ['after_or_equal:inicio'] : [])],
            'produto_id' => ['nullable', 'integer', 'exists:produtos,id'],
            'setor_id' => ['nullable', 'integer', 'exists:setores,id'],
        ], ['fim.after_or_equal' => 'A data final deve ser igual ou posterior à inicial.',
            'date_format' => 'Informe uma data válida para :attribute.', 'exists' => 'Selecione um filtro válido para :attribute.']);
        if (! $request->filled('inicio') && ! $request->filled('fim')) {
            $hoje = now('America/Sao_Paulo');
            $filtros['inicio'] = $hoje->copy()->subDays(29)->toDateString();
            $filtros['fim'] = $hoje->toDateString();
        }
        $consulta = Perda::query()
            ->when($request->user()->perfil === 'embalador', fn ($q) => $q->where('usuario_id', $request->user()->id))
            ->when($filtros['inicio'] ?? null, fn ($q, $valor) => $q->whereDate('data_perda', '>=', $valor))
            ->when($filtros['fim'] ?? null, fn ($q, $valor) => $q->whereDate('data_perda', '<=', $valor))
            ->when($filtros['produto_id'] ?? null, fn ($q, $valor) => $q->where('produto_id', $valor))
            ->when($filtros['setor_id'] ?? null, fn ($q, $valor) => $q->where('setor_id', $valor));
        $totais = (clone $consulta)->selectRaw('COALESCE(SUM(quantidade), 0) as quantidade, COALESCE(SUM(valor_total), 0) as prejuizo')->first();
        $perdas = $consulta->with(['produto', 'setor', 'usuario'])->orderByDesc('data_perda')->orderByDesc('id')->paginate(15)->withQueryString();
        $produtos = Produto::orderBy('nome')->get();
        $setores = Setor::orderBy('nome')->get();

        return view('perdas.index', compact('perdas', 'totais', 'produtos', 'setores', 'filtros'));
    }

    public function create()
    {
        Gate::authorize('create', Perda::class);
        $perda = new Perda(['data_perda' => now('America/Sao_Paulo')->toDateString()]);
        if (auth()->user()->perfil === 'embalador') {
            $perda->setor_id = Setor::where('nome', 'Embalagem')->value('id');
        }

        return view('perdas.formulario', $this->formulario($perda));
    }

    public function store(PerdaRequest $request)
    {
        $perda = $this->salvarComFoto($request, function ($foto) use ($request) {
            $dados = $request->safe()->only(['produto_id', 'setor_id', 'quantidade', 'motivo', 'data_perda']);
            $produto = Produto::lockForUpdate()->findOrFail($dados['produto_id']);
            if (! $produto->ativo) {
                throw ValidationException::withMessages(['produto_id' => 'Selecione uma referência ativa.']);
            }

            $perda = new Perda([...$dados, ...$this->valores($produto->valor_referencia, (int) $dados['quantidade']), 'usuario_id' => $request->user()->id]);
            $perda->foto = $foto;
            $perda->save();

            return $perda;
        });

        return redirect()->route('perdas.show', $perda)->with('success', 'Perda registrada com sucesso!');
    }

    public function show(Perda $perda)
    {
        Gate::authorize('view', $perda);
        $perda->load(['produto', 'setor', 'usuario']);
        $correcoes = auth()->user()->can('gerenciar-desempenho')
            ? $perda->correcoes()->with('usuario')->orderByDesc('id')->paginate(10)
            : collect();

        return view('perdas.show', compact('perda', 'correcoes'));
    }

    public function edit(Perda $perda)
    {
        Gate::authorize('update', $perda);

        return view('perdas.formulario', $this->formulario($perda));
    }

    public function foto(Perda $perda)
    {
        Gate::authorize('view', $perda);
        abort_unless($perda->foto && Storage::disk('local')->exists($perda->foto), 404);

        return Storage::disk('local')->response($perda->foto, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function update(PerdaRequest $request, Perda $perda)
    {
        $this->salvarComFoto($request, function ($foto) use ($request, $perda) {
            $registro = Perda::lockForUpdate()->findOrFail($perda->id);
            Gate::authorize('update', $registro);
            // Compara o estado salvo para rejeitar correções feitas sobre uma versão desatualizada.
            if (! hash_equals($this->versao($registro), $request->validated('versao'))) {
                throw ValidationException::withMessages(['versao' => 'Este registro foi corrigido por outra pessoa. Reabra a tela de correção para atualizar os dados.']);
            }
            $dados = $request->safe()->only(['produto_id', 'setor_id', 'quantidade', 'motivo', 'data_perda']);
            $produto = Produto::withTrashed()->lockForUpdate()->findOrFail($dados['produto_id']);
            $mesmoProduto = (int) $dados['produto_id'] === $registro->produto_id;
            if (! $mesmoProduto && ! $produto->ativo) {
                throw ValidationException::withMessages(['produto_id' => 'Selecione uma referência ativa.']);
            }
            $antes = $this->retrato($registro);
            $preco = $mesmoProduto ? $registro->valor_unitario_registrado : $produto->valor_referencia;
            $registro->fill([...$dados, ...$this->valores($preco, (int) $dados['quantidade'])]);
            if ($foto !== null) {
                $registro->foto = $foto;
            }
            if (! $registro->isDirty()) {
                throw ValidationException::withMessages(['justificativa' => 'Altere ao menos um campo para registrar uma correção.']);
            }
            $registro->save();
            $registro->correcoes()->create(['usuario_id' => $request->user()->id,
                'justificativa' => $request->validated('justificativa'), 'antes' => $antes, 'depois' => $this->retrato($registro)]);
        });

        return redirect()->route('perdas.show', $perda)->with('success', 'Correção registrada com histórico preservado.');
    }

    private function salvarComFoto(PerdaRequest $request, callable $salvar)
    {
        $foto = $request->file('foto')?->store('fotos-perdas', 'local');
        if ($foto === false) {
            throw ValidationException::withMessages(['foto' => 'Não foi possível salvar a foto. Tente novamente.']);
        }

        try {
            return DB::transaction(fn () => $salvar($foto));
        } catch (\Throwable $erro) {
            if ($foto !== null) {
                Storage::disk('local')->delete($foto);
            }
            throw $erro;
        }
    }

    private function formulario(Perda $perda): array
    {
        $perda->loadMissing('usuario');
        $produtos = Produto::withTrashed()->where(fn ($q) => $q->where('ativo', true)->when($perda->exists, fn ($q) => $q->orWhere('id', $perda->produto_id)))->orderBy('nome')->get();
        $setores = Setor::when(auth()->user()->perfil === 'embalador', fn ($consulta) => $consulta->where('nome', 'Embalagem'))->orderBy('nome')->get();
        $versao = $perda->exists ? $this->versao($perda) : null;

        return compact('perda', 'produtos', 'setores', 'versao');
    }

    private function versao(Perda $perda): string
    {
        return hash('sha256', json_encode([$perda->getRawOriginal(), $perda->correcoes()->count()]));
    }

    private function retrato(Perda $perda): array
    {
        return [...$perda->only(['produto_id', 'setor_id', 'usuario_id', 'quantidade', 'motivo', 'valor_unitario_registrado', 'valor_total', 'foto']),
            'data_perda' => $perda->data_perda->format('Y-m-d'),
            'produto' => $perda->produto()->value('nome'), 'setor' => $perda->setor()->value('nome')];
    }

    private function valores(?string $preco, int $quantidade): array
    {
        if ($preco === null) {
            throw ValidationException::withMessages(['produto_id' => 'Informe o valor de referência no cadastro da referência antes de registrar a perda.']);
        }
        // Calcula em centavos e confere o limite de DECIMAL(12,2) antes da multiplicação.
        $centavos = (int) str_replace('.', '', $preco);
        if ($centavos < 0 || ($centavos > 0 && $quantidade > intdiv(999999999999, $centavos))) {
            throw ValidationException::withMessages(['quantidade' => 'O prejuízo total excede o limite de R$ 9.999.999.999,99.']);
        }
        $total = $centavos * $quantidade;

        return ['valor_unitario_registrado' => $preco, 'valor_total' => intdiv($total, 100).'.'.str_pad((string) ($total % 100), 2, '0', STR_PAD_LEFT)];
    }
}
