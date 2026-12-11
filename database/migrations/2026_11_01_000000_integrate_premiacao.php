<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producoes', fn (Blueprint $t) => $t->decimal('dias_equivalentes', 2, 1)->nullable());
        Schema::table('pontuacoes', fn (Blueprint $t) => $t->json('premio_dados')->nullable());

    }

    public function down(): void
    {
        Schema::table('pontuacoes', fn (Blueprint $t) => $t->dropColumn('premio_dados'));
        Schema::table('producoes', fn (Blueprint $t) => $t->dropColumn('dias_equivalentes'));
    }
};
