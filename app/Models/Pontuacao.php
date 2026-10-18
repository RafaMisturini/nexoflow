<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pontuacao extends Model
{
    protected $table = 'pontuacoes';

    protected $fillable = [
        'colaborador_id',
        'usuario_id',
        'mes',
        'ano',
        'pontuacao'
    ];

    protected $casts = [
        'mes' => 'integer',
        'ano' => 'integer',
        'pontuacao' => 'decimal:2'
    ];

    public function colaborador(): BelongsTo
    {
        return $this->belongsTo(Colaborador::class, 'colaborador_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
