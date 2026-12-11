<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MetaSetor extends Model
{
    public const INICIO_INJETORA = '2026-10-01';
    public const META_INICIAL_INJETORA = 300;
    public const TIPO_INJETORA = 'injetora';

    public static function inicioProximaMeta(): string
    {
        return now('America/Sao_Paulo')->startOfMonth()->addMonth()->toDateString();
    }

    public static function usaMetaColetiva(?Setor $setor, string $data): bool
    {
        return $data >= self::INICIO_INJETORA
            && Str::lower(trim(Str::ascii($setor?->nome ?? ''))) === 'producao';
    }

    protected $table = 'metas_setor';

    protected $fillable = ['setor_id', 'usuario_id', 'tipo_produto', 'meta_diaria', 'inicio', 'justificativa'];

    protected $casts = ['inicio' => 'date', 'meta_diaria' => 'decimal:2'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
