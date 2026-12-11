<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colaboradores', function (Blueprint $table) {
            $table->foreignId('usuario_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('colaboradores', function (Blueprint $table) {
            $table->dropForeign(['usuario_id']);
            $table->dropUnique(['usuario_id']);
            $table->dropColumn('usuario_id');
        });
    }
};
