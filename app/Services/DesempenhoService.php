<?php

namespace App\Services;

use App\Models\DesempenhoHistorico;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class DesempenhoService
{
    public function centesimos(mixed $valor): int
    {
        if (! is_scalar($valor) || ! preg_match('/^\d{1,10}(\.\d{1,2})?$/D', (string) $valor)) {
            throw ValidationException::withMessages(['pontos' => 'Informe números positivos com até duas casas decimais.']);
        }
        [$inteiro, $decimal] = array_pad(explode('.', (string) $valor), 2, '');

        return (int) $inteiro * 100 + (int) str_pad($decimal, 2, '0');
    }

    public function decimal(int $valor): string
    {
        return intdiv($valor, 100).'.'.str_pad((string) ($valor % 100), 2, '0', STR_PAD_LEFT);
    }

    public function versao($registro, string $tipo): string
    {
        return hash('sha256', json_encode([$registro->getRawOriginal(), DesempenhoHistorico::where('tipo', $tipo)->where('registro_id', $registro->id)->count()]));
    }

    public function conferirVersao($registro, string $tipo, string $versao): void
    {
        if (! hash_equals($this->versao($registro, $tipo), $versao)) {
            throw ValidationException::withMessages(['versao' => 'Registro alterado por outra pessoa. Reabra a tela antes de corrigir.']);
        }
    }

    public function historico(string $tipo, $registro, User $user, string $justificativa, ?array $antes): void
    {
        DesempenhoHistorico::create(['tipo' => $tipo, 'registro_id' => $registro->id, 'usuario_id' => $user->id,
            'justificativa' => $justificativa, 'antes' => $antes, 'depois' => $registro->toArray()]);
    }
}
