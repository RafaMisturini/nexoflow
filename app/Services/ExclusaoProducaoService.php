<?php

namespace App\Services;

use App\Models\Colaborador;
use App\Models\DesempenhoHistorico;
use App\Models\Pontuacao;
use App\Models\Producao;
use App\Models\ProducaoInjetora;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExclusaoProducaoService
{
    public function excluir(Producao|ProducaoInjetora $producao, User $usuario, array $dados): void
    {
        abort_unless($usuario->ativo && $usuario->perfil === 'gerente', 403);

        DB::transaction(function () use ($producao, $usuario, $dados) {
            // O fechamento mensal também bloqueia colaboradores antes de conferir as apurações.
            $acabamento = $producao instanceof Producao;
            Colaborador::withTrashed()->when($acabamento, fn ($q) => $q->whereKey($producao->colaborador_id))
                ->orderBy('id')->lockForUpdate()->get();
            $registro = $producao->newQuery()->lockForUpdate()->findOrFail($producao->id);
            $tipo = $acabamento ? 'producao_correcao' : 'injetora';
            app(DesempenhoService::class)->conferirVersao($registro, $tipo, $dados['versao']);

            if ($acabamento) {
                app(PremiacaoService::class)->conferirProducoes([], $registro);
            } else {
                foreach (Pontuacao::whereNotNull('premio_dados')->get() as $avaliacao) {
                    $premio = $avaliacao->premio_dados;
                    $dia = $registro->data_producao->toDateString();
                    if (($premio['status'] ?? '') === 'aprovado'
                        && ($premio['regra'] ?? '') === '2026-10-meta-coletiva-injetora'
                        && $dia >= $premio['inicio'] && $dia <= $premio['fim']) {
                        throw ValidationException::withMessages(['exclusao' => 'Período com prêmio aprovado. Reabra a apuração com justificativa antes de excluir a produção.']);
                    }
                }
            }

            DesempenhoHistorico::where('tipo', $tipo)->where('registro_id', $registro->id)->delete();
            $registro->delete();
        });
    }
}
