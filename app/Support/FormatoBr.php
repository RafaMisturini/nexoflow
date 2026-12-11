<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class FormatoBr
{
    public static function numero(mixed $valor, int $casas = 2): string
    {
        return $valor === null ? 'Não informado' : number_format((float) $valor, $casas, ',', '.');
    }

    public static function data(mixed $valor): string
    {
        return empty($valor) ? 'Não informado' : CarbonImmutable::parse($valor)->format('d/m/Y');
    }

    public static function horario(mixed $valor): string
    {
        return empty($valor) ? 'Não informado' : CarbonImmutable::parse($valor, 'UTC')->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i');
    }
}
