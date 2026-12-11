<?php

namespace App\Support;

class Cpf
{
    public static function numeros(string $valor): string
    {
        return preg_replace('/\D/', '', $valor);
    }

    public static function valido(string $cpf): bool
    {
        if (! preg_match('/^\d{11}$/', $cpf) || preg_match('/^(\d)\1{10}$/', $cpf)) return false;
        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) $soma += (int) $cpf[$i] * ($t + 1 - $i);
            $digito = ($soma * 10) % 11;
            if (($digito === 10 ? 0 : $digito) !== (int) $cpf[$t]) return false;
        }
        return true;
    }

}
