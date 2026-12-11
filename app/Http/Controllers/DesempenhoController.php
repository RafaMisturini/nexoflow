<?php

namespace App\Http\Controllers;

use App\Models\MetaSetor;
use App\Models\Pontuacao;
use App\Models\Setor;
use App\Services\FechamentoPremiacaoService;
use App\Services\PremiacaoService;
use App\Services\RankingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DesempenhoController extends Controller
{
    private function acesso(bool $gerente = false): void
    {
        $user = auth()->user();
        abort_unless($user?->ativo && in_array($user->perfil, $gerente ? ['gerente'] : ['gerente', 'lider'], true), 403);
    }

    private function periodo(Request $request): array
    {
        $dados = $request->validate(['mes' => ['nullable', 'integer', 'between:1,12'], 'ano' => ['nullable', 'integer', 'between:2000,2100']]);

        return [(int) ($dados['mes'] ?? now()->month), (int) ($dados['ano'] ?? now()->year)];
    }

    public function metas(Request $request)
    {
        $this->acesso();
        $request->validate(['aba' => ['nullable', Rule::in(['metas', 'apuracao'])]]);
        if ($request->query('aba') === 'apuracao') {
            return app(PremiacaoController::class)->index($request, app(PremiacaoService::class));
        }
        if (! $request->filled('aba') && ! $request->filled('colaborador_id')) {
            return app(ResumoPremiacaoController::class)->index($request, app(FechamentoPremiacaoService::class));
        }
        [$mes, $ano] = $this->periodo($request);
        $request->validate(['colaborador_id' => ['nullable', 'integer', 'exists:colaboradores,id'], 'setor_id' => ['nullable', 'integer', 'exists:setores,id']]);
        [$inicio, $fim] = app(PremiacaoService::class)->periodo($mes, $ano);
        $calculo = ['inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()];
        $setores = Setor::orderBy('nome')->get();
        $setorId = $request->integer('setor_id');
        $setor = $setorId ? $setores->firstWhere('id', $setorId) : ($setores->firstWhere('nome', 'Acabamento') ?? $setores->first());
        $metasSetor = $setor ? MetaSetor::with('usuario')->where('setor_id', $setor->id)->orderByDesc('inicio')->orderBy('tipo_produto')->get() : collect();

        return view('desempenho.metas', compact('mes', 'ano', 'calculo', 'setores', 'setor', 'metasSetor'));
    }

    public function avaliacoes(Request $request)
    {
        $this->acesso();
        [$mes, $ano] = $this->periodo($request);
        $avaliacoes = Pontuacao::with(['colaborador', 'usuario'])->where('mes', $mes)->where('ano', $ano)->orderBy('colaborador_id')->paginate(20)->withQueryString();

        return view('desempenho.avaliacoes', compact('avaliacoes', 'mes', 'ano'));
    }

    public function avaliacaoShow(Pontuacao $avaliacao)
    {
        $this->acesso();
        return redirect()->route('premiacao.index', ['colaborador_id' => $avaliacao->colaborador_id, 'mes' => $avaliacao->mes, 'ano' => $avaliacao->ano]);
    }

    public function ranking(Request $request)
    {
        $this->acesso();
        [$mes, $ano] = $this->periodo($request);
        $filtros = $request->validate(['tipo_produto' => ['nullable', Rule::in(['cuba', 'tampo'])]]);
        $tipoProduto = $filtros['tipo_produto'] ?? null;
        $ranking = app(RankingService::class)->mensal($mes, $ano, $tipoProduto);

        return view('desempenho.ranking', compact('ranking', 'mes', 'ano', 'tipoProduto'));
    }
}
