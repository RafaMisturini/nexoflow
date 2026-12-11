<?php

namespace App\Http\Controllers;

use App\Models\Produto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdutoController extends Controller
{
    private function verificarGerente(): void
    {
        abort_unless(
            auth()->user()?->ativo &&
            auth()->user()?->perfil === 'gerente',
            403,
            'Acesso não autorizado.'
        );
    }

    public function index(Request $request): View
    {
        $this->verificarGerente();

        $filtros = $request->validate(['busca' => ['nullable', 'string', 'max:150'], 'excluidos' => ['nullable', 'boolean']]);
        $excluidos = $request->boolean('excluidos');
        $busca = trim($filtros['busca'] ?? '');
        $produtos = Produto::query()->when($excluidos, fn ($consulta) => $consulta->onlyTrashed())
            ->when($busca !== '', fn ($consulta) => $consulta->where(fn ($consulta) => $consulta
                ->where('nome', 'like', '%'.$busca.'%')->orWhere('codigo', 'like', '%'.$busca.'%')))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('produtos.index', compact('produtos', 'busca', 'excluidos'));
    }

    public function create(): View
    {
        $this->verificarGerente();

        return view('produtos.formulario', ['produto' => new Produto(['ativo' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->verificarGerente();

        $request->merge(['codigo' => trim((string) $request->input('codigo'))]);
        $excluido = Produto::onlyTrashed()->where('codigo', $request->input('codigo'))->first();
        if ($excluido) return redirect()->route('produtos.index')->with('restaurar_produto', $excluido->id);

        $dados = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('produtos', 'codigo'),
            ],
            'nome' => ['nullable', 'string', 'max:150'],
            'tipo_produto' => [
                'required',
                Rule::in(['cuba', 'tampo']),
            ],
            'valor_referencia' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
            'ativo' => ['required', 'boolean'],
        ]);

        Produto::create($dados);

        return redirect()
            ->route('produtos.index')
            ->with('success', 'Produto cadastrado com sucesso!');
    }

    public function show(Produto $produto): RedirectResponse
    {
        $this->verificarGerente();

        return redirect()->route('produtos.edit', $produto);
    }

    public function edit(Produto $produto): View
    {
        $this->verificarGerente();

        return view('produtos.formulario', compact('produto'));
    }

    public function update(
        Request $request,
        Produto $produto
    ): RedirectResponse {
        $this->verificarGerente();

        $dados = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('produtos', 'codigo')
                    ->ignore($produto->id),
            ],
            'nome' => ['nullable', 'string', 'max:150'],
            'tipo_produto' => [
                'required',
                Rule::in(['cuba', 'tampo']),
            ],
            'valor_referencia' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
            'ativo' => ['required', 'boolean'],
        ]);

        $produto->update($dados);

        return redirect()
            ->route('produtos.index')
            ->with('success', 'Produto atualizado com sucesso!');
    }

    public function destroy(Produto $produto): RedirectResponse
    {
        $this->verificarGerente();

        $produto->update(['ativo' => false]);

        return redirect()
            ->route('produtos.index')
            ->with('success', 'Produto desativado com sucesso!');
    }
    public function excluir(Produto $produto): RedirectResponse
    {
        $this->verificarGerente();
        \Illuminate\Support\Facades\DB::transaction(function () use ($produto) {
            $registro = Produto::lockForUpdate()->findOrFail($produto->id);
            $registro->update(['ativo' => false]);
            $registro->delete();
        });
        return redirect()->route('produtos.index')->with('success', 'Produto excluído. O histórico foi preservado e o cadastro pode ser restaurado.')->with('acao', 'exclusao');
    }

    public function restaurar(int $id): RedirectResponse
    {
        $this->verificarGerente();
        \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $produto = Produto::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $produto->restore();
            $produto->update(['ativo' => true]);
        });
        return redirect()->route('produtos.index')->with('success', 'Produto restaurado com o mesmo histórico.');
    }

}
