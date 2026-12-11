<?php

namespace App\Services;

use App\Models\Colaborador;
use App\Models\DesempenhoHistorico;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ColaboradorAcessoService
{
    public function versao(Colaborador $colaborador): string
    {
        return hash('sha256', json_encode([$colaborador->getRawOriginal(), $colaborador->usuario?->getRawOriginal(),
            DesempenhoHistorico::where('tipo', 'colaborador_acesso')->where('registro_id', $colaborador->id)->count()]));
    }

    public function salvar(array $dados, User $gerente, ?Colaborador $original = null): Colaborador
    {
        abort_unless($gerente->ativo && $gerente->perfil === 'gerente', 403);

        return DB::transaction(function () use ($dados, $gerente, $original) {
            $colaborador = $original ? Colaborador::lockForUpdate()->findOrFail($original->id) : new Colaborador;
            $usuario = $colaborador->usuario_id ? User::lockForUpdate()->findOrFail($colaborador->usuario_id) : null;
            $colaborador->setRelation('usuario', $usuario);
            if ($original && isset($dados['versao']) && ! hash_equals($this->versao($colaborador), $dados['versao'])) {
                throw ValidationException::withMessages(['versao' => 'O cadastro ou acesso foi alterado. Reabra a edição antes de salvar.']);
            }
            $antes = $original ? $this->retrato($colaborador, $usuario) : null;
            $modo = $dados['acesso'] ?? ($usuario ? 'preservar' : 'sem');
            $novaConta = false;
            if ($modo === 'criar') {
                abort_if($usuario !== null, 403);
                $usuario = new User;
                $novaConta = true;
            }
            if ($usuario && $usuario->perfil === 'gerente') {
                throw ValidationException::withMessages(['acesso' => 'Contas de gerente não são administradas pelo cadastro de colaboradores.']);
            }
            $colaborador->fill(collect($dados)->only(['nome', 'sigla', 'cpf', 'setor_id', 'ativo'])->all());
            $senhaAlterada = false;
            if ($usuario) {
                if (in_array($modo, ['criar', 'manter'], true)) {
                    $usuario->name = $colaborador->nome;
                    $usuario->email = $dados['email_acesso'];
                    $usuario->perfil = $dados['perfil_acesso'];
                    $usuario->ativo = $colaborador->ativo && (bool) $dados['acesso_ativo'];
                    if (! empty($dados['password'])) {
                        $usuario->password = $dados['password'];
                        $senhaAlterada = true;
                    }
                } elseif (! $colaborador->ativo) {
                    $usuario->ativo = false;
                }
                $mudouAcesso = $usuario->isDirty(['email', 'perfil', 'ativo', 'password'])
                    || ($original && $colaborador->isDirty('setor_id'));
                if ($original && $mudouAcesso && mb_strlen(trim($dados['justificativa_acesso'] ?? '')) < 10) {
                    throw ValidationException::withMessages(['justificativa_acesso' => 'Justifique a alteração de acesso com ao menos 10 caracteres.']);
                }
                if (! $novaConta && $mudouAcesso) {
                    $usuario->remember_token = null;
                    if (config('session.driver') === 'database') {
                        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $usuario->id)->delete();
                    }
                }
                $usuario->save();
                $colaborador->usuario_id = $usuario->id;
            }
            $colaborador->save();
            $depois = $this->retrato($colaborador, $usuario);
            $depois['senha_definida_ou_alterada'] = $senhaAlterada;
            DesempenhoHistorico::create(['tipo' => 'colaborador_acesso', 'registro_id' => $colaborador->id, 'usuario_id' => $gerente->id,
                'justificativa' => $dados['justificativa_acesso'] ?? ($original ? 'Atualização do cadastro do colaborador' : 'Cadastro do colaborador e configuração de acesso'),
                'antes' => $antes, 'depois' => $depois]);

            return $colaborador;
        });
    }

    private function retrato(Colaborador $colaborador, ?User $usuario): array
    {
        return [...$colaborador->only(['id', 'nome', 'sigla', 'setor_id', 'ativo', 'usuario_id']),
            'conta' => $usuario?->only(['id', 'name', 'email', 'perfil', 'ativo'])];
    }
}
