<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produto extends Model
{
    protected $table = 'produtos';

    protected $fillable = [
        'codigo',
        'nome',
        'tipo_produto',
        'valor_referencia',
        'ativo'
    ];

    protected $casts = [
        'valor_referencia' => 'decimal:2',
        'ativo' => 'boolean'
    ];

    public function perdas(): HasMany
    {
        return $this->hasMany(Perda::class, 'produto_id');
    }
}
