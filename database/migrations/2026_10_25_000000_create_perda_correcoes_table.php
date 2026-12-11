<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perda_correcoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perda_id')->constrained('perdas')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('justificativa', 500);
            $table->json('antes');
            $table->json('depois');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perda_correcoes');
    }
};
