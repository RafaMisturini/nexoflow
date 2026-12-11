<?php

namespace App\Http\Controllers;

use App\Models\Colaborador;
use App\Models\DesempenhoHistorico;
use App\Models\Pontuacao;
use App\Models\Producao;
use App\Services\DesempenhoService;
use App\Services\PremiacaoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PremiacaoController extends Controller
{
    private function acesso(bool $gerente = false): void
    {
        abort_unless(auth()->user()?->ativo && in_array(auth()->user()->perfil, $gerente ? ['gerente'] : ['gerente', 'lider'], true), 403);
    }

    public function index(Request $requisicao, PremiacaoService $servico)
    {
        $this->acesso();
        $dados = $requisicao->validate(['colaborador_id' => ['nullable', 'integer', 'exists:colaboradores,id'], 'mes' => ['nullable', 'integer', 'between:1,12'], 'ano' => ['nullable', 'integer', 'between:2000,2100']]);
        $mes = (int) ($dados['mes'] ?? $servico->agora()->month);
        $ano = (int) ($dados['ano'] ?? $servico->agora()->year);
        $colaboradores = Colaborador::orderBy('nome')->get();
        $colaborador = isset($dados['colaborador_id']) ? Colaborador::findOrFail($dados['colaborador_id']) : null;
        $calculo = $colaborador ? $servico->calcular($colaborador->id, $mes, $ano) : null;
        // Os lançamentos existem mesmo quando a meta ainda não permite apurar os pontos.
        $producaoRegistrada = 0;
        $diasTrabalhadosRegistrados = 0;
        $mediaProducaoDiaria = null;
        $metaColetiva = isset($calculo['producao_injetora_por_dia']);
        if ($metaColetiva) {
            $producaoRegistrada = $calculo['quantidade'];
            $diasTrabalhadosRegistrados = $calculo['dias_equivalentes'];
            if ($diasTrabalhadosRegistrados > 0) {
                $mediaProducaoDiaria = $producaoRegistrada / $diasTrabalhadosRegistrados;
            }
        } elseif ($colaborador) {
            $lancamentos = Producao::where('colaborador_id', $colaborador->id)
                ->whereDate('data_producao', '>=', $calculo['inicio'])
                ->whereDate('data_producao', '<=', $calculo['fim'])->get(['quantidade', 'dias_equivalentes']);
            $producaoRegistrada = $lancamentos->sum('quantidade');
            $diasTrabalhadosRegistrados = $lancamentos->sum(fn ($registro) => match ($registro->dias_equivalentes) {
                '0.5' => 0.5, '1.0' => 1, default => 0,
            });
            if ($diasTrabalhadosRegistrados > 0 && $lancamentos->every(fn ($registro) => in_array($registro->dias_equivalentes, ['0.5', '1.0'], true))) {
                $mediaProducaoDiaria = $producaoRegistrada / $diasTrabalhadosRegistrados;
            }
        }
        $avaliacao = $colaborador ? Pontuacao::where('colaborador_id', $colaborador->id)->where('mes', $mes)->where('ano', $ano)->first() : null;
        $versao = $avaliacao ? app(DesempenhoService::class)->versao($avaliacao, 'avaliacao') : '';
        $historicos = $avaliacao ? DesempenhoHistorico::with('usuario')->where('tipo', 'avaliacao')->where('registro_id', $avaliacao->id)->orderByDesc('id')->get() : collect();

        return view('desempenho.premiacao', compact('colaboradores', 'colaborador', 'mes', 'ano', 'calculo', 'avaliacao', 'versao', 'historicos', 'producaoRegistrada', 'diasTrabalhadosRegistrados', 'mediaProducaoDiaria', 'metaColetiva'));
    }

    public function salvar(Request $requisicao, PremiacaoService $servico, DesempenhoService $auditoria)
    {
        $this->acesso(true);
        $dados = $requisicao->validate(['colaborador_id' => ['required', 'integer', 'exists:colaboradores,id'], 'mes' => ['required', 'integer', 'between:1,12'], 'ano' => ['required', 'integer', 'between:2000,2100'],
            'zelo' => ['required', 'integer', Rule::in([0, 10, 20])], 'assiduidade' => ['required', 'integer', Rule::in([0, 10, 40])], 'relacionamento' => ['required', 'integer', Rule::in([0, 5, 10])],
            'observacoes' => ['nullable', 'string', 'max:2000'], 'justificativa' => ['nullable', 'string', 'min:10', 'max:500'],
            'conferencia' => ['required', 'accepted'],
            'acao' => ['required', Rule::in(['salvar', 'aprovar', 'reabrir'])], 'versao' => ['nullable', 'string']]);
        DB::transaction(function () use ($dados, $requisicao, $servico, $auditoria) {
            Colaborador::lockForUpdate()->findOrFail($dados['colaborador_id']);
            $registro = Pontuacao::where('colaborador_id', $dados['colaborador_id'])->where('mes', $dados['mes'])->where('ano', $dados['ano'])->lockForUpdate()->first();
            if ($registro) {
                $auditoria->conferirVersao($registro, 'avaliacao', $dados['versao'] ?? '');
            } elseif (! empty($dados['versao'])) {
                throw ValidationException::withMessages(['versao' => 'Avaliação não encontrada. Reabra a tela.']);
            }
            $antes = $registro?->toArray();
            $observacoes = $dados['observacoes'] ?? null;
            $justificativa = $dados['justificativa'] ?? null;
            if ($dados['acao'] === 'reabrir') {
                if (($registro?->premio_dados['status'] ?? null) !== 'aprovado') {
                    throw ValidationException::withMessages(['acao' => 'Somente uma aprovação pode ser reaberta.']);
                }
                if (! $justificativa) {
                    throw ValidationException::withMessages(['justificativa' => 'Informe a justificativa para reabrir a avaliação.']);
                }
                $premio = $registro->premio_dados;
                $premio['status'] = 'rascunho';
                $premio['aprovado_por'] = null;
                $premio['aprovado_em'] = null;
                $registro->premio_dados = $premio;
                $registro->save();
                $auditoria->historico('avaliacao', $registro, $requisicao->user(), $justificativa, $antes);

                return;
            }
            if (($registro?->premio_dados['status'] ?? null) === 'aprovado') {
                throw ValidationException::withMessages(['acao' => 'Reabra a aprovação antes de corrigir.']);
            }
            $calculo = $servico->calcular($dados['colaborador_id'], $dados['mes'], $dados['ano']);
            if ($calculo['pontos_metas'] === null) {
                throw ValidationException::withMessages(['producao' => implode(' ', $calculo['pendencias'])]);
            }
            if ($calculo['inicio'] > $servico->agora()->toDateString()) {
                throw ValidationException::withMessages(['mes' => 'O período ainda não começou.']);
            }
            if ($dados['acao'] === 'aprovar' && $calculo['fim'] >= $servico->agora()->toDateString()) {
                throw ValidationException::withMessages(['acao' => 'Aprovação exige período encerrado.']);
            }
            $criterios = [['nome' => 'Atingimento de metas', 'peso' => '30.00', 'pontos' => (string) $calculo['pontos_metas']], ['nome' => 'Zelo patrimonial', 'peso' => '20.00', 'pontos' => $dados['zelo']], ['nome' => 'Assiduidade', 'peso' => '40.00', 'pontos' => $dados['assiduidade']], ['nome' => 'Relacionamento interpessoal', 'peso' => '10.00', 'pontos' => $dados['relacionamento']]];
            $total = array_sum(array_map(fn ($x) => $auditoria->centesimos($x['pontos']), $criterios));
            $correcao = $registro && (
                $registro->criterios_registrados != $criterios || $registro->observacoes !== $observacoes
            );
            if ($registro) {
                foreach ($calculo as $campo => $valor) {
                    if (json_encode($registro->premio_dados[$campo] ?? null) !== json_encode($valor)) {
                        $correcao = true;
                    }
                }
            }
            if ($correcao && ! $justificativa) {
                throw ValidationException::withMessages(['justificativa' => 'Informe a justificativa para corrigir a avaliação.']);
            }
            $registro ??= new Pontuacao(['colaborador_id' => $dados['colaborador_id'], 'mes' => $dados['mes'], 'ano' => $dados['ano'], 'usuario_id' => $requisicao->user()->id]);
            $registro->fill(['pontuacao' => $auditoria->decimal($total), 'criterios_registrados' => $criterios, 'observacoes' => $observacoes,
                'premio_dados' => [...$calculo, 'status' => $dados['acao'] === 'aprovar' ? 'aprovado' : 'rascunho', 'base_centavos' => 100000, 'calculado_centavos' => $servico->valor($total),
                    'percentual' => $auditoria->decimal($total),
                    'valor_centavos' => $servico->valor($total),
                    'conferencia' => $observacoes,
                    'aprovado_por' => $dados['acao'] === 'aprovar' ? $requisicao->user()->id : null, 'aprovado_em' => $dados['acao'] === 'aprovar' ? $servico->agora()->toIso8601String() : null, 'fuso' => 'America/Sao_Paulo']]);
            $registro->save();
            $auditoria->historico('avaliacao', $registro, $requisicao->user(), $justificativa ?? ($dados['acao'] === 'aprovar' ? 'Aprovação da avaliação mensal.' : 'Registro da avaliação mensal.'), $antes);
        });

        return back()->with('success', 'Apuração registrada com auditoria.');
    }
}
