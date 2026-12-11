<?php

namespace App\Policies;

use App\Models\Producao;
use App\Models\User;

class ProducaoPolicy
{
    public function delete(User $user, Producao $producao): bool
    {
        return $user->ativo && $user->perfil === 'gerente';
    }

    public function viewAny(User $user): bool
    {
        return $user->ativo && in_array($user->perfil, ['gerente', 'lider', 'embalador'], true)
            && !($user->perfil === 'lider' && $user->podeRegistrarInjetora());
    }

    public function create(User $user): bool
    {
        return $user->ativo && in_array($user->perfil, ['gerente', 'embalador'], true);
    }

    public function update(User $user, Producao $producao): bool
    {
        return $this->create($user) && (
            $user->perfil === 'gerente' ||
            $producao->usuario_id === $user->id
        );
    }
}
