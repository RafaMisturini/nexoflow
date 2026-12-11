<?php

namespace App\Services;

use App\Models\Colaborador;
use App\Models\MetaSetor;
use App\Models\Pontuacao;
use App\Models\Setor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MetaSetorService
{
    public function cadastrar(array $dados, User $usuario): MetaSetor
    {
        abort_unless($usuario->ativo && $usuario->perfil === 'gerente', 403);

        return DB::transaction(function () use ($dados, $usuario) {
            // Serializa cadastros do mesmo setor para impedir vigências concorrentes.
            $setor = Setor::lockForUpdate()->findOrFail($dados['setor_id']);
            $dados['inicio'] = MetaSetor::inicioProximaMeta();
            $coletiva = $dados['tipo_produto'] === MetaSetor::TIPO_INJETORA;
            if ($coletiva !== MetaSetor::usaMetaColetiva($setor, $dados['inicio'])) {
                throw ValidationException::withMessages(['tipo_produto' => 'Selecione o tipo de meta válido para este setor e data.']);
            }
            if ((float) $dados['meta_diaria'] < 1 || floor((float) $dados['meta_diaria']) !== (float) $dados['meta_diaria']) {
                throw ValidationException::withMessages(['meta_diaria' => 'Informe uma quantidade inteira e positiva de peças.']);
            }
            // Aprovações também bloqueiam o colaborador, evitando corrida com a nova meta.
            Colaborador::where('setor_id', $dados['setor_id'])->orderBy('id')->lockForUpdate()->get();
            $ultima = MetaSetor::where('setor_id', $dados['setor_id'])->where('tipo_produto', $dados['tipo_produto'])->latest('inicio')->first();
            if ($ultima && $dados['inicio'] <= $ultima->inicio->toDateString()) {
                throw ValidationException::withMessages(['inicio' => 'Já existe uma meta programada para o próximo mês ou para uma data posterior.']);
            }
            $aprovacoes = Pontuacao::whereHas('colaborador', fn ($consulta) => $consulta->where('setor_id', $dados['setor_id']))
                ->whereNotNull('premio_dados')->get();
            foreach ($aprovacoes as $avaliacao) {
                $premio = $avaliacao->premio_dados;
                if (($premio['status'] ?? '') === 'aprovado' && ($premio['fim'] ?? '') >= $dados['inicio']) {
                    throw ValidationException::withMessages(['inicio' => 'Esta data alcança um período com prêmio aprovado no setor. Escolha uma data posterior ou reabra as avaliações com justificativa antes de alterar a meta.']);
                }
            }
            $dados['justificativa'] = $dados['justificativa'] ?? '';
            $meta = MetaSetor::create([...$dados, 'usuario_id' => $usuario->id]);
            app(DesempenhoService::class)->historico('meta_setor', $meta, $usuario, $dados['justificativa'] ?: 'Meta do setor cadastrada.', null);

            return $meta;
        });
    }
}
