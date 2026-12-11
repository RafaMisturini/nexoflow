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
        'data_producao',
        'dias_equivalentes',
    ];

    protected $casts = [
        'quantidade' => 'integer',
        'dias_equivalentes' => 'decimal:1',
        'data_producao' => 'date',
    ];

    public function colaborador(): BelongsTo
    {
        return $this->belongsTo(Colaborador::class, 'colaborador_id')->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
