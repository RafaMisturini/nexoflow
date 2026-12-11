<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Colaborador extends Model
{
    use SoftDeletes;

    protected $table = 'colaboradores';

    protected $fillable = [
        'nome',
        'sigla',
        'cpf',
        'setor_id',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class, 'setor_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function producoes(): HasMany
    {
        return $this->hasMany(Producao::class, 'colaborador_id');
    }

    public function pontuacoes(): HasMany
    {
        return $this->hasMany(Pontuacao::class, 'colaborador_id');
    }

    public function podeExcluir(): bool
    {
        return $this->usuario_id === null
            && ! $this->producoes()->exists()
            && ! $this->pontuacoes()->exists();
    }
}
