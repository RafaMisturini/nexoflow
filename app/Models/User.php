<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'perfil',
        'ativo'
    ];

    protected $hidden = [
        'password',
        'remember_token'
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ativo' => 'boolean'
        ];
    }

    public function producoes(): HasMany
    {
        return $this->hasMany(Producao::class, 'usuario_id');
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
