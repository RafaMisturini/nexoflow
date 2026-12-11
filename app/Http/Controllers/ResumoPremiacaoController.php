<?php

namespace App\Http\Controllers;

use App\Models\DesempenhoHistorico;
use App\Models\MetaSetor;
use App\Models\Pontuacao;
use App\Models\Producao;
use App\Models\User;
use App\Services\FechamentoPremiacaoService;
use App\Services\PremiacaoService;
use Illuminate\Http\Request;

class ResumoPremiacaoController extends Controller
{
    private function acesso(bool $gerente = false): void
    {
        abort_unless(auth()->user()?->ativo && in_array(auth()->user()->perfil, $gerente ? ['gerente'] : ['gerente', 'lider'], true), 403);
    }

    public function index(Request $request, FechamentoPremiacaoService $service)
    {
        $this->acesso();
        $dados = $request->validate(['mes' => ['nullable', 'integer', 'between:1,12'], 'ano' => ['nullable', 'integer', 'between:2000,2100']]);
        $agora = app(PremiacaoService::class)->agora();
        $mes = (int) ($dados['mes'] ?? $agora->month);
        $ano = (int) ($dados['ano'] ?? $agora->year);

        $resumo = $service->resumo($mes, $ano);
        $premiacao = app(PremiacaoService::class);
        [$inicio, $fim] = $premiacao->periodo($mes, $ano);
        $producoes = Producao::whereDate('data_producao', '>=', $inicio->toDateString())
            ->whereDate('data_producao', '<=', $fim->toDateString())
            ->selectRaw('colaborador_id, SUM(quantidade) as quantidade')->groupBy('colaborador_id')->pluck('quantidade', 'colaborador_id');
        $setoresComMeta = MetaSetor::whereDate('inicio', '<=', $fim->toDateString())->pluck('setor_id');
        $indicadores = [];
        foreach ($resumo['linhas'] as $linha) {
            $id = $linha['colaborador']->id;
            $calculo = $premiacao->calcular($id, $mes, $ano);
            $metaColetiva = isset($calculo['producao_injetora_por_dia']);
            $situacao = $linha['status'];
            if (! $linha['avaliacao']) {
                $semMeta = ! $metaColetiva && ! $setoresComMeta->contains($linha['colaborador']->setor_id);
                $situacao = $semMeta ? 'Sem meta' : ($calculo['pendencias'] ? 'Conferir produção' : 'Aguardando avaliação');
            }
            $indicadores[$id] = ['quantidade' => $metaColetiva ? $calculo['quantidade'] : (int) ($producoes[$id] ?? 0), 'atingimento' => $calculo['atingimento'], 'situacao' => $situacao, 'metaColetiva' => $metaColetiva];
        }

        return view('desempenho.resumo', [...$resumo, 'mes' => $mes, 'ano' => $ano, 'indicadores' => $indicadores]);
    }

    public function fechar(Request $request, FechamentoPremiacaoService $service)
    {
        $this->acesso(true);
        $dados = $request->validate(['mes' => ['required', 'integer', 'between:1,12'], 'ano' => ['required', 'integer', 'between:2000,2100'], 'versao' => ['required', 'string'], 'justificativa' => ['required', 'string', 'min:10', 'max:500'], 'conferencia' => ['accepted']]);
        $quantidade = $service->fechar($dados['mes'], $dados['ano'], $dados['versao'], $dados['justificativa'], $request->user());

        return redirect()->route('premiacao.resumo', $request->only(['mes', 'ano']))->with('success', $quantidade.' avaliação(ões) aprovada(s). Nenhum pagamento foi realizado.');
    }

    public function ficha(Pontuacao $avaliacao)
    {
        $this->acesso();
        $avaliacao->load(['colaborador.setor', 'usuario']);
        $aprovador = User::find($avaliacao->premio_dados['aprovado_por'] ?? null);
        $historicos = DesempenhoHistorico::with('usuario')->where('tipo', 'avaliacao')->where('registro_id', $avaliacao->id)->orderBy('id')->get();

        return view('desempenho.ficha', compact('avaliacao', 'aprovador', 'historicos'));
    }
}
