<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->converter('pia', 'tampo');
    }

    public function down(): void
    {
        $this->converter('tampo', 'pia');
    }

    private function converter(string $anterior, string $novo): void
    {
        // Aceita os dois códigos durante a conversão, inclusive no SQLite dos testes.
        foreach (['produtos', 'producoes'] as $tabela) {
            Schema::table($tabela, fn (Blueprint $table) => $table->enum('tipo_produto', ['cuba', 'pia', 'tampo'])->change());
        }

        DB::transaction(function () use ($anterior, $novo) {
            foreach (['produtos', 'producoes', 'metas_setor'] as $tabela) {
                DB::table($tabela)->where('tipo_produto', $anterior)->update(['tipo_produto' => $novo]);
            }

            // Converte apenas identificadores estruturados; textos, notas e valores permanecem iguais.
            foreach (['pontuacoes' => ['premio_dados'], 'desempenho_historicos' => ['antes', 'depois'], 'perda_correcoes' => ['antes', 'depois']] as $tabela => $colunas) {
                DB::table($tabela)->orderBy('id')->chunkById(100, function ($registros) use ($tabela, $colunas, $anterior, $novo) {
                    foreach ($registros as $registro) {
                        $alteracoes = [];
                        foreach ($colunas as $coluna) {
                            if ($registro->$coluna === null) continue;
                            $dados = json_decode($registro->$coluna, true, 512, JSON_THROW_ON_ERROR);
                            $convertidos = $this->converterEstrutura($dados, $anterior, $novo);
                            if ($dados !== $convertidos) {
                                $alteracoes[$coluna] = json_encode($convertidos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                            }
                        }
                        if ($alteracoes) DB::table($tabela)->where('id', $registro->id)->update($alteracoes);
                    }
                });
            }
        });

        foreach (['produtos', 'producoes'] as $tabela) {
            Schema::table($tabela, fn (Blueprint $table) => $table->enum('tipo_produto', ['cuba', $novo])->change());
        }
    }

    private function converterEstrutura(mixed $dados, string $anterior, string $novo): mixed
    {
        if (! is_array($dados)) return $dados;
        $resultado = [];
        foreach ($dados as $chave => $valor) {
            $chaveNova = $chave === $anterior ? $novo : $chave;
            $resultado[$chaveNova] = in_array($chave, ['tipo', 'tipo_produto'], true) && $valor === $anterior
                ? $novo : $this->converterEstrutura($valor, $anterior, $novo);
        }

        return $resultado;
    }
};
