<?php

namespace App\Http\Controllers;

use App\Http\Requests\ColaboradorRequest;
use App\Models\Colaborador;
use App\Models\DesempenhoHistorico;
use App\Models\Setor;
use App\Services\ColaboradorAcessoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ColaboradorController extends Controller
{
    private function verificarGerente(): void
    {
        abort_unless(auth()->user()?->ativo && auth()->user()?->perfil === 'gerente', 403, 'Acesso não autorizado.');
    }

    public function index(Request $request): View
    {
        $this->verificarGerente();
        $filtros = $request->validate(['busca' => ['nullable', 'string', 'max:150'], 'excluidos' => ['nullable', 'boolean']]);
        $excluidos = $request->boolean('excluidos');
        $busca = trim($filtros['busca'] ?? '');
        $colaboradores = Colaborador::with(['setor', 'usuario'])->when($excluidos, fn ($consulta) => $consulta->onlyTrashed())
            ->when($busca !== '', fn ($consulta) => $consulta->where(fn ($consulta) => $consulta
                ->where('nome', 'like', '%'.$busca.'%')->orWhere('sigla', 'like', '%'.$busca.'%')))
            ->orderByDesc('id')->paginate(10)->withQueryString();

        return view('colaboradores.index', compact('colaboradores', 'busca', 'excluidos'));
    }

    public function create(): View
    {
        $this->verificarGerente();
        $colaborador = new Colaborador(['ativo' => true]);

        return view('colaboradores.formulario', $this->formulario($colaborador));
    }

    public function store(ColaboradorRequest $request, ColaboradorAcessoService $service): RedirectResponse
    {
        $service->salvar($request->validated(), $request->user());

        return redirect()->route('colaboradores.index')->with('success', 'Colaborador cadastrado com sucesso!');
    }

    public function show(Colaborador $colaborador): RedirectResponse
    {
        $this->verificarGerente();

        return redirect()->route('colaboradores.edit', $colaborador);
    }

    public function edit(Colaborador $colaborador): View
    {
        $this->verificarGerente();

        return view('colaboradores.formulario', $this->formulario($colaborador));
    }

    public function update(ColaboradorRequest $request, Colaborador $colaborador, ColaboradorAcessoService $service): RedirectResponse
    {
        $service->salvar($request->validated(), $request->user(), $colaborador);

        return redirect()->route('colaboradores.index')->with('success', 'Colaborador e acesso atualizados com sucesso!');
    }

    public function destroy(Request $request, Colaborador $colaborador, ColaboradorAcessoService $service): RedirectResponse
    {
        $this->verificarGerente();
        $dados = $request->validate(['versao' => ['nullable', 'string']]);
        $service->salvar(['ativo' => false, 'acesso' => 'preservar',
            'justificativa_acesso' => 'Desativação do colaborador e do acesso pelo gerente.', ...$dados], $request->user(), $colaborador);

        return redirect()->route('colaboradores.index')->with('success', 'Colaborador desativado. O acesso vinculado também foi desativado.');
    }

    public function excluir(Request $request, Colaborador $colaborador, ColaboradorAcessoService $service): RedirectResponse
    {
        $this->verificarGerente();
        DB::transaction(function () use ($request, $colaborador, $service) {
            $registro = Colaborador::lockForUpdate()->findOrFail($colaborador->id);
            $service->salvar(['ativo' => false, 'acesso' => 'preservar',
                'justificativa_acesso' => 'Exclusão do colaborador, com bloqueio do acesso e preservação do histórico.'], $request->user(), $registro);
            $registro->delete();
        });
        return redirect()->route('colaboradores.index')->with('success', 'Colaborador excluído e acesso bloqueado. O histórico foi preservado.')->with('acao', 'exclusao');
    }

    public function restaurar(int $id): RedirectResponse
    {
        $this->verificarGerente();
        DB::transaction(function () use ($id) {
            $colaborador = Colaborador::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $colaborador->restore();
            $colaborador->update(['ativo' => true]);
        });
        return redirect()->route('colaboradores.index')->with('success', 'Colaborador restaurado com o mesmo histórico. O acesso ao sistema permanece bloqueado; libere-o na edição se necessário.');
    }

    private function formulario(Colaborador $colaborador): array
    {
        $colaborador->loadMissing('usuario');
        $setores = Setor::orderBy('nome')->get();
        $versao = $colaborador->exists ? app(ColaboradorAcessoService::class)->versao($colaborador) : null;
        $historicos = $colaborador->exists ? DesempenhoHistorico::with('usuario')->where('tipo', 'colaborador_acesso')->where('registro_id', $colaborador->id)->latest('id')->get() : collect();

        return compact('colaborador', 'setores', 'versao', 'historicos');
    }
}
