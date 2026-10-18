<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producao extends Model
{
    protected $table = 'producoes';

    protected $fillable = [
        'colaborador_id',
        'usuario_id',
        'tipo_produto',
        'quantidade',
        'data_producao'
    ];

    protected $casts = [
        'quantidade' => 'integer',
        'data_producao' => 'date'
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
