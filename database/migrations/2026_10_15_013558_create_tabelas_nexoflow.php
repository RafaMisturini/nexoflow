
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Perfis de acesso dos usuários do Laravel
        Schema::table('users', function (Blueprint $table) {
            $table->enum('perfil', [
                'gerente',
                'lider',
                'embalador'
            ])->default('embalador');

            $table->boolean('ativo')->default(true);
        });

        // Modelos específicos utilizados no controle de perdas
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 50)->unique();
            $table->string('nome', 150);
            $table->enum('tipo_produto', ['cuba', 'pia']);
            $table->decimal('valor_referencia', 10, 2);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        // Metas de produção por tipo de peça
        Schema::create('metas_producao', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo_produto', ['cuba', 'pia']);
            $table->decimal('media_diaria_meta', 10, 2);
            $table->date('data_inicio');
            $table->date('data_fim')->nullable();
            $table->timestamps();

            $table->index(['tipo_produto', 'data_inicio']);
        });

        // Produção registrada pelos embaladores
        Schema::create('producoes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('colaborador_id')
                ->constrained('colaboradores')
                ->restrictOnDelete();

            $table->foreignId('usuario_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->enum('tipo_produto', ['cuba', 'pia']);
            $table->unsignedInteger('quantidade');
            $table->date('data_producao');
            $table->timestamps();

            $table->index([
                'colaborador_id',
                'tipo_produto',
                'data_producao'
            ]);
        });

        // Registro das perdas
        Schema::create('perdas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('produto_id')
                ->constrained('produtos')
                ->restrictOnDelete();

            $table->foreignId('setor_id')
                ->constrained('setores')
                ->restrictOnDelete();

            $table->foreignId('usuario_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('quantidade');
            $table->string('motivo', 255);
            $table->decimal('valor_unitario_registrado', 10, 2);
            $table->decimal('valor_total', 12, 2);
            $table->date('data_perda');
            $table->timestamps();

            $table->index('data_perda');
        });

        // Pontuação mensal registrada pelo gerente
        Schema::create('pontuacoes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('colaborador_id')
                ->constrained('colaboradores')
                ->restrictOnDelete();

            $table->foreignId('usuario_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('mes');
            $table->unsignedSmallInteger('ano');
            $table->decimal('pontuacao', 8, 2);
            $table->timestamps();

            $table->unique([
                'colaborador_id',
                'mes',
                'ano'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pontuacoes');
        Schema::dropIfExists('perdas');
        Schema::dropIfExists('producoes');
        Schema::dropIfExists('metas_producao');
        Schema::dropIfExists('produtos');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['perfil', 'ativo']);
        });
    }
};
