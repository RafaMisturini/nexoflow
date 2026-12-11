<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $tabela) {
            $tabela->string('nome', 150)->nullable()->change();
            $tabela->decimal('valor_referencia', 10, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('produtos')->whereNull('nome')->orWhereNull('valor_referencia')->exists()) {
            throw new RuntimeException('Preencha os dados opcionais antes de reverter, sem apagar os produtos.');
        }
        Schema::table('produtos', function (Blueprint $tabela) {
            $tabela->string('nome', 150)->nullable(false)->change();
            $tabela->decimal('valor_referencia', 10, 2)->nullable(false)->change();
        });
    }
};
