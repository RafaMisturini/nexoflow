<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metas_setor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('setor_id')->constrained('setores')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('tipo_produto', 10);
            $table->decimal('meta_diaria', 10, 2);
            $table->date('inicio');
            $table->string('justificativa', 500);
            $table->timestamps();
            $table->unique(['setor_id', 'tipo_produto', 'inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metas_setor');
    }
};
