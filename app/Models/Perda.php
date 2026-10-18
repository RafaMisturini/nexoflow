<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Perda extends Model
{
    protected $table = 'perdas';

    protected $fillable = [
        'produto_id',
        'setor_id',
        'usuario_id',
        'quantidade',
        'motivo',
        'valor_unitario_registrado',
        'valor_total',
        'data_perda'
    ];

    protected $casts = [
        'quantidade' => 'integer',
        'valor_unitario_registrado' => 'decimal:2',
        'valor_total' => 'decimal:2',
        'data_perda' => 'date'
    ];

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class, 'setor_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
