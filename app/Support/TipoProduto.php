<?php

namespace App\Support;

class TipoProduto
{

    public const OPCOES = ['cuba' => 'Cuba', 'tampo' => 'Tampo'];

    public static function rotulo(?string $tipo): string
    {
        return self::OPCOES[$tipo] ?? 'Não informado';
    }
}
