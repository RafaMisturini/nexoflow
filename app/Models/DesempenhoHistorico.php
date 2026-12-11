<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesempenhoHistorico extends Model
{
    protected $table = 'desempenho_historicos';

    protected $guarded = ['id'];

    protected $casts = ['antes' => 'array', 'depois' => 'array'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
