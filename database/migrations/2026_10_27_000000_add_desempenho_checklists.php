<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pontuacoes', function (Blueprint $table) {
            $table->json('criterios_registrados')->nullable();
            $table->text('observacoes')->nullable();
        });
        Schema::create('desempenho_historicos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 30);
            $table->unsignedBigInteger('registro_id');
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('justificativa', 500);
            $table->json('antes')->nullable();
            $table->json('depois');
            $table->timestamps();
            $table->index(['tipo', 'registro_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desempenho_historicos');
        Schema::table('pontuacoes', function (Blueprint $table) {
            $table->dropColumn(['criterios_registrados', 'observacoes']);
        });
    }
};
