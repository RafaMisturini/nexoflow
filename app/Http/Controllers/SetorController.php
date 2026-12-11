<?php

namespace App\Http\Controllers;

use App\Models\Setor;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class SetorController extends Controller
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

        $setores = Setor::orderBy('nome')->paginate(10);

        return view('setores.index', compact('setores'));
    }

    public function create(): View
    {
        $this->verificarGerente();

        return view('setores.formulario', ['setor' => new Setor]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->verificarGerente();

        $dados = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('setores', 'nome'),
            ],
            'descricao' => ['nullable', 'string'],
        ]);

        Setor::create($dados);

        return redirect()
            ->route('setores.index')
            ->with('success', 'Setor cadastrado com sucesso!');
    }

    public function show(Setor $setor): RedirectResponse
    {
        $this->verificarGerente();

        return redirect()->route('setores.edit', $setor);
    }

    public function edit(Setor $setor): View
    {
        $this->verificarGerente();

        return view('setores.formulario', compact('setor'));
    }

    public function update(Request $request, Setor $setor): RedirectResponse
    {
        $this->verificarGerente();

        $dados = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('setores', 'nome')->ignore($setor->id),
            ],
            'descricao' => ['nullable', 'string'],
        ]);

        $setor->update($dados);

        return redirect()
            ->route('setores.index')
            ->with('success', 'Setor atualizado com sucesso!');
    }

    public function destroy(Setor $setor): RedirectResponse
    {
        $this->verificarGerente();

        if ($setor->colaboradores()->exists() ||
            $setor->perdas()->exists()) {
            return redirect()
                ->route('setores.index')
                ->with(
                    'error',
                    'Não é possível excluir um setor que possui colaboradores ou perdas vinculadas.'
                );
        }

        $setor->delete();

        return redirect()
            ->route('setores.index')
            ->with('success', 'Setor excluído com sucesso!')->with('acao', 'exclusao');
    }
}
