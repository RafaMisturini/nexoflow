<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producoes_injetora', function (Blueprint $t) {
            $t->id();
            $t->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $t->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $t->string('codigo_modelo', 50);
            $t->string('descricao_modelo', 150);
            $t->date('data_producao');
            $t->unsignedInteger('quantidade');
            $t->timestamps();
            $t->unique(['produto_id', 'data_producao']);
            $t->index('data_producao');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producoes_injetora');
    }
};
