<?php

namespace App\Services;

use App\Models\Colaborador;
use App\Models\Pontuacao;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FechamentoPremiacaoService
{
    public function resumo(int $mes, int $ano): array
    {
        $avaliacoes = Pontuacao::with('usuario')->where('mes', $mes)->where('ano', $ano)->get()->keyBy('colaborador_id');
        // Inativos com avaliação permanecem visíveis; ativos sem avaliação são pendências.
        $colaboradores = Colaborador::withTrashed()->with(['setor', 'usuario'])
            ->where(fn ($q) => $q->where('ativo', true)->orWhereIn('id', $avaliacoes->keys()))
            ->orderBy('nome')->get()
            ->reject(function ($colaborador) {
                $setor = \Illuminate\Support\Str::lower(trim(\Illuminate\Support\Str::ascii($colaborador->setor?->nome ?? '')));

                return $setor === 'embalagem'
                    || ($colaborador->usuario?->perfil === 'lider' && $setor !== 'producao');
            });
        $ids = $colaboradores->pluck('id');
        $avaliacoes = $avaliacoes->filter(fn ($avaliacao) => $ids->contains($avaliacao->colaborador_id));
        $linhas = $colaboradores->map(function ($colaborador) use ($avaliacoes) {
            $avaliacao = $avaliacoes->get($colaborador->id);
            $status = $this->determinarSituacao($avaliacao);

            return compact('colaborador', 'avaliacao', 'status');
        });
        $versao = hash('sha256', json_encode($linhas->map(fn ($linha) => [
            $linha['colaborador']->getRawOriginal(),
            $linha['avaliacao'] ? app(DesempenhoService::class)->versao($linha['avaliacao'], 'avaliacao') : null,
        ])->all()));
        $totalCentavos = $avaliacoes->sum(fn ($avaliacao) => $avaliacao->premio_dados['valor_centavos'] ?? 0);
        $aprovados = $linhas->where('status', 'Aprovado')->count();
        $rascunhos = $linhas->where('status', 'Rascunho')->count();
        $pendentes = $linhas->count() - $aprovados - $rascunhos;

        return compact('linhas', 'versao', 'totalCentavos', 'aprovados', 'rascunhos', 'pendentes');
    }

    public function fechar(int $mes, int $ano, string $versao, string $justificativa, User $usuario): int
    {
        abort_unless($usuario->ativo && $usuario->perfil === 'gerente', 403);

        return DB::transaction(function () use ($mes, $ano, $versao, $justificativa, $usuario) {
            $servico = app(PremiacaoService::class);
            [, $fim] = $servico->periodo($mes, $ano);
            if ($fim->toDateString() >= $servico->agora()->toDateString()) {
                throw ValidationException::withMessages(['fechamento' => 'Aguarde o encerramento do mês para aprovar.']);
            }
            Colaborador::withTrashed()->orderBy('id')->lockForUpdate()->get();
            Pontuacao::where('mes', $mes)->where('ano', $ano)->orderBy('id')->lockForUpdate()->get();
            $resumo = $this->resumo($mes, $ano);
            if (! hash_equals($resumo['versao'], $versao)) {
                throw ValidationException::withMessages(['versao' => 'O resumo foi alterado. Atualize a página e confira novamente.']);
            }
            if ($resumo['linhas']->isEmpty() || $resumo['pendentes']) {
                throw ValidationException::withMessages(['fechamento' => 'Conclua as avaliações pendentes antes de aprovar o mês. Avaliações anteriores precisam de revisão individual.']);
            }
            $quantidade = 0;
            foreach ($resumo['linhas'] as $linha) {
                if ($linha['status'] === 'Aprovado') {
                    continue;
                }
                $registro = $linha['avaliacao'];
                $calculo = $servico->calcular($registro->colaborador_id, $mes, $ano);
                foreach ($calculo as $campo => $valor) {
                    if (json_encode($registro->premio_dados[$campo] ?? null) !== json_encode($valor)) {
                        throw ValidationException::withMessages(['fechamento' => 'Revise a apuração de '.$linha['colaborador']->nome.': a produção ou a regra mudou desde o rascunho.']);
                    }
                }
                $antes = $registro->toArray();
                $registro->premio_dados = [...$registro->premio_dados, 'status' => 'aprovado', 'aprovado_por' => $usuario->id, 'aprovado_em' => $servico->agora()->toIso8601String()];
                $registro->save();
                app(DesempenhoService::class)->historico('avaliacao', $registro, $usuario, $justificativa, $antes);
                $quantidade++;
            }

            return $quantidade;
        });
    }

    private function determinarSituacao(?Pontuacao $avaliacao): string
    {
        if ($avaliacao === null) {
            return 'Não avaliado';
        }
        if (! $avaliacao->premio_dados) {
            return 'Avaliação anterior';
        }
        if (($avaliacao->premio_dados['status'] ?? '') === 'aprovado') {
            return 'Aprovado';
        }

        return 'Rascunho';
    }
}
