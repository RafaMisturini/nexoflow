<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'perfil',
        'ativo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'ativo' => 'boolean',
        ];
    }

    public function producoes(): HasMany
    {
        return $this->hasMany(Producao::class, 'usuario_id');
    }

    public function colaborador(): HasOne
    {
        return $this->hasOne(Colaborador::class, 'usuario_id');
    }

    public function podeRegistrarInjetora(): bool
    {
        if (! $this->ativo) {
            return false;
        }
        if ($this->perfil === 'gerente') {
            return true;
        }
        if ($this->perfil !== 'lider') {
            return false;
        }

        $colaborador = $this->colaborador()->with('setor')->where('ativo', true)->first();

        return $colaborador?->setor !== null
            && Str::lower(trim(Str::ascii($colaborador->setor->nome))) === 'producao';
    }

    public function perdas(): HasMany
    {
        return $this->hasMany(Perda::class, 'usuario_id');
    }

    public function pontuacoes(): HasMany
    {
        return $this->hasMany(Pontuacao::class, 'usuario_id');
    }
}
