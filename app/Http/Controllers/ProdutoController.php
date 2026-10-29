<?php

namespace App\Http\Controllers;

use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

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

    public function index(): View
    {
        $this->verificarGerente();

        $produtos = Produto::orderBy('nome')->paginate(10);

        return view('produtos.index', compact('produtos'));
    }

    public function create(): View
    {
        $this->verificarGerente();

        return view('produtos.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->verificarGerente();

        $dados = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('produtos', 'codigo'),
            ],
            'nome' => ['required', 'string', 'max:150'],
            'tipo_produto' => [
                'required',
                Rule::in(['cuba', 'pia']),
            ],
            'valor_referencia' => [
                'required',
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

        return view('produtos.edit', compact('produto'));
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
            'nome' => ['required', 'string', 'max:150'],
            'tipo_produto' => [
                'required',
                Rule::in(['cuba', 'pia']),
            ],
            'valor_referencia' => [
                'required',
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
}
