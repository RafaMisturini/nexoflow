<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetaProducao extends Model
{
    protected $table = 'metas_producao';

    protected $fillable = [
        'tipo_produto',
        'media_diaria_meta',
        'data_inicio',
        'data_fim'
    ];

    protected $casts = [
        'media_diaria_meta' => 'decimal:2',
        'data_inicio' => 'date',
        'data_fim' => 'date'
    ];
}
