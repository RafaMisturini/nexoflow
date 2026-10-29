<?php

namespace App\Http\Controllers;

use App\Models\Colaborador;
use App\Models\Setor;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class ColaboradorController extends Controller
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

        $colaboradores = Colaborador::with('setor')
            ->orderBy('nome')
            ->paginate(10);

        return view('colaboradores.index', compact('colaboradores'));
    }

    public function create(): View
    {
        $this->verificarGerente();

        $setores = Setor::orderBy('nome')->get();

        return view('colaboradores.create', compact('setores'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->verificarGerente();

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'sigla' => [
                'required',
                'string',
                'max:20',
                Rule::unique('colaboradores', 'sigla'),
            ],
            'setor_id' => [
                'required',
                'integer',
                Rule::exists('setores', 'id'),
            ],
            'ativo' => ['required', 'boolean'],
        ]);

        Colaborador::create($dados);

        return redirect()
            ->route('colaboradores.index')
            ->with('success', 'Colaborador cadastrado com sucesso!');
    }

    public function show(Colaborador $colaborador): RedirectResponse
    {
        $this->verificarGerente();

        return redirect()->route('colaboradores.edit', $colaborador);
    }

    public function edit(Colaborador $colaborador): View
    {
        $this->verificarGerente();

        $setores = Setor::orderBy('nome')->get();

        return view('colaboradores.edit', compact('colaborador', 'setores'));
    }

    public function update(
        Request $request,
        Colaborador $colaborador
    ): RedirectResponse {
        $this->verificarGerente();

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'sigla' => [
                'required',
                'string',
                'max:20',
                Rule::unique('colaboradores', 'sigla')
                    ->ignore($colaborador->id),
            ],
            'setor_id' => [
                'required',
                'integer',
                Rule::exists('setores', 'id'),
            ],
            'ativo' => ['required', 'boolean'],
        ]);

        $colaborador->update($dados);

        return redirect()
            ->route('colaboradores.index')
            ->with('success', 'Colaborador atualizado com sucesso!');
    }

    public function destroy(Colaborador $colaborador): RedirectResponse
    {
        $this->verificarGerente();

        $colaborador->update(['ativo' => false]);

        return redirect()
            ->route('colaboradores.index')
            ->with('success', 'Colaborador desativado com sucesso!');
    }
}
