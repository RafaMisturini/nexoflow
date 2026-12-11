<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerdaCorrecao extends Model
{
    protected $table = 'perda_correcoes';

    protected $fillable = ['usuario_id', 'justificativa', 'antes', 'depois'];

    protected $casts = ['antes' => 'array', 'depois' => 'array'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function perda(): BelongsTo
    {
        return $this->belongsTo(Perda::class);
    }
}
