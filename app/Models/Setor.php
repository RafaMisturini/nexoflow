<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Setor extends Model
{
    protected $table = 'setores';

    protected $fillable = [
        'nome',
        'descricao'
    ];

    public function colaboradores(): HasMany
    {
        return $this->hasMany(Colaborador::class, 'setor_id');
    }

    public function perdas(): HasMany
    {
        return $this->hasMany(Perda::class, 'setor_id');
    }
}
