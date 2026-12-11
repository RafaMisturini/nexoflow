<?php

namespace App\Policies;

use App\Models\Perda;
use App\Models\User;

class PerdaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->ativo && in_array($user->perfil, ['gerente', 'lider'], true);
    }

    public function listar(User $user): bool
    {
        return $this->viewAny($user) || ($user->ativo && $user->perfil === 'embalador');
    }

    public function view(User $user, Perda $perda): bool
    {
        return $this->viewAny($user) || ($user->ativo && $user->perfil === 'embalador' && $perda->usuario_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) || ($user->ativo && $user->perfil === 'embalador');
    }

    public function update(User $user, Perda $perda): bool
    {
        return $user->ativo && ($user->perfil === 'gerente'
            || ($user->perfil === 'lider' && $perda->usuario_id === $user->id));
    }
}
