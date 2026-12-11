<?php

namespace Tests\Feature;

use App\Models\{Colaborador, Perda, Producao, ProducaoInjetora, Produto, Setor, User};
use App\Support\Cpf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExclusaoCadastrosTest extends TestCase
{
    use RefreshDatabase { refreshDatabase as private refreshIsolatedDatabase; }

    private User $gerente;
    private Setor $setor;

    public function refreshDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') throw new \RuntimeException('Testes exigem SQLite em memória.');
        $this->refreshIsolatedDatabase();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerente = User::factory()->create(['perfil' => 'gerente', 'ativo' => true]);
        $this->setor = Setor::create(['nome' => 'Acabamento']);
        $this->actingAs($this->gerente);
    }

    private function produto(): Produto
    {
        return Produto::create(['codigo' => 'REF-REST', 'nome' => 'Referência teste', 'tipo_produto' => 'cuba', 'ativo' => true, 'valor_referencia' => 50]);
    }

    private function pessoa(): Colaborador
    {
        return Colaborador::create(['nome' => 'Colaborador teste', 'sigla' => 'CT', 'cpf' => '52998224725', 'setor_id' => $this->setor->id, 'ativo' => true]);
    }

    public function test_produto_inativa_exclui_restaurando_mesmo_id_e_historico(): void
    {
        $produto = $this->produto();
        $perda = Perda::create(['produto_id' => $produto->id, 'setor_id' => $this->setor->id, 'usuario_id' => $this->gerente->id, 'quantidade' => 3, 'valor_unitario_registrado' => 50, 'valor_total' => 150, 'motivo' => 'Trincada', 'data_perda' => '2026-10-01']);
        ProducaoInjetora::create(['produto_id' => $produto->id, 'usuario_id' => $this->gerente->id, 'codigo_modelo' => $produto->codigo, 'descricao_modelo' => 'Referência teste', 'data_producao' => '2026-10-01', 'quantidade' => 15]);
        $this->get(route('produtos.index'))->assertOk()->assertSee('dados vinculados')->assertSee('Inativar');
        $this->delete(route('produtos.destroy', $produto))->assertRedirect();
        $this->assertFalse($produto->fresh()->ativo);
        $this->assertNull($produto->fresh()->deleted_at);
        $this->delete(route('produtos.excluir', $produto))->assertRedirect();
        $this->assertSoftDeleted('produtos', ['id' => $produto->id]);
        $this->assertSame($produto->id, $perda->fresh()->produto->id);
        $this->get(route('perdas.create'))->assertOk()->assertViewHas('produtos', fn ($itens) => ! $itens->contains('id', $produto->id));
        $this->post(route('perdas.store'), ['produto_id' => $produto->id, 'setor_id' => $this->setor->id, 'quantidade' => 1, 'motivo' => 'Trincada', 'data_perda' => '2026-10-01'])->assertSessionHasErrors('produto_id');
        $this->get(route('produtos.index'))->assertDontSee('REF-REST');
        $this->get(route('produtos.index', ['excluidos' => 1]))->assertOk()->assertSee('REF-REST')->assertSee('Restaurar');
        $this->get(route('relatorios.index', ['tipo' => 'perdas', 'inicio' => '2026-10-01', 'fim' => '2026-10-31']))->assertOk()->assertSee('REF-REST')->assertViewHas('totais', fn ($t) => (int) $t->quantidade === 3);
        $this->get(route('relatorios.index', ['tipo' => 'perdas', 'produto_id' => $produto->id, 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'formato' => 'imprimir']))->assertOk()->assertSee('REF-REST');
        $this->get(route('relatorios.index', ['tipo' => 'injetora', 'produto_id' => $produto->id, 'inicio' => '2026-10-01', 'fim' => '2026-10-31']))->assertOk()->assertSee('REF-REST');
        $this->post(route('produtos.store'), ['codigo' => 'REF-REST'])->assertSessionHas('restaurar_produto', $produto->id);
        $this->post(route('produtos.restaurar', $produto->id))->assertRedirect();
        $this->assertTrue($produto->fresh()->ativo);
        $this->assertDatabaseCount('produtos', 1);
        $this->assertSame('150.00', $perda->fresh()->valor_total);
    }

    public function test_colaborador_excluido_preserva_producao_bloqueia_conta_e_restauracao_nao_libera_acesso(): void
    {
        $pessoa = $this->pessoa();
        $conta = User::factory()->create(['perfil' => 'embalador', 'ativo' => true]);
        $pessoa->usuario_id = $conta->id;
        $pessoa->save();
        $producao = Producao::create(['colaborador_id' => $pessoa->id, 'usuario_id' => $this->gerente->id, 'tipo_produto' => 'cuba', 'quantidade' => 10, 'dias_equivalentes' => 1, 'data_producao' => '2026-10-01']);
        $this->delete(route('colaboradores.excluir', $pessoa))->assertRedirect();
        $this->assertSoftDeleted('colaboradores', ['id' => $pessoa->id]);
        $this->assertFalse($conta->fresh()->ativo);
        $this->assertSame($pessoa->nome, $producao->fresh()->colaborador->nome);
        $this->get(route('producoes.create'))->assertOk()->assertViewHas('colaboradores', fn ($itens) => ! $itens->contains('id', $pessoa->id));
        $this->post(route('producoes.store'), ['colaborador_id' => $pessoa->id, 'tipo_produto' => 'cuba', 'quantidade' => 1, 'dias_equivalentes' => 1, 'data_producao' => '2026-10-01'])->assertSessionHasErrors('colaborador_id');
        $this->get(route('relatorios.index', ['tipo' => 'producao', 'inicio' => '2026-10-01', 'fim' => '2026-10-31']))->assertOk()->assertSee($pessoa->nome)->assertViewHas('totais', fn ($t) => (int) $t->quantidade === 10);
        $this->get(route('relatorios.index', ['tipo' => 'producao', 'colaborador_id' => $pessoa->id, 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'formato' => 'imprimir']))->assertOk()->assertSee($pessoa->nome);
        $this->post(route('colaboradores.store'), ['cpf' => '529.982.247-25'])->assertSessionHas('restaurar_colaborador', $pessoa->id);
        $this->post(route('colaboradores.restaurar', $pessoa->id))->assertRedirect();
        $this->assertTrue($pessoa->fresh()->ativo);
        $this->assertFalse($conta->fresh()->ativo);
        $this->assertDatabaseCount('colaboradores', 1);
    }

    public function test_cpf_valida_normaliza_e_rejeita_duplicado_sem_marcador_de_teste(): void
    {
        $dados = ['nome' => 'Pessoa', 'sigla' => 'P', 'cpf' => '529.982.247-25', 'setor_id' => $this->setor->id, 'ativo' => 1, 'acesso' => 'sem'];
        $resposta = $this->post(route('colaboradores.store'), [...$dados, 'cpf' => '123']);
        $resposta->assertSessionHasErrors(['cpf' => 'O CPF deve conter 11 números.']);
        $this->assertCount(1, session('errors')->get('cpf'));
        $this->post(route('colaboradores.store'), [...$dados, 'cpf' => '111.111.111-11'])->assertSessionHasErrors('cpf');
        $this->post(route('colaboradores.store'), $dados)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('colaboradores', ['cpf' => '52998224725']);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('colaboradores', 'cpf_ficticio'));
        $this->post(route('colaboradores.store'), [...$dados, 'sigla' => 'P2'])->assertSessionHasErrors('cpf');
        $this->get(route('colaboradores.index'))->assertSee('Deseja realmente excluir este cadastro?');
    }

    public function test_apenas_gerente_pode_inativar_excluir_e_restaurar(): void
    {
        $produto = $this->produto();
        $pessoa = $this->pessoa();
        foreach (['lider', 'embalador'] as $perfil) {
            $this->actingAs(User::factory()->create(['perfil' => $perfil, 'ativo' => true]));
            foreach (['produtos' => $produto, 'colaboradores' => $pessoa] as $tipo => $registro) {
                $this->delete(route($tipo.'.destroy', $registro))->assertForbidden();
                $this->delete(route($tipo.'.excluir', $registro))->assertForbidden();
                $this->post(route($tipo.'.restaurar', $registro->id))->assertForbidden();
            }
        }
        $this->assertNull($produto->fresh()->deleted_at);
        $this->assertNull($pessoa->fresh()->deleted_at);
    }

    public function test_formularios_unificados_preservam_cadastro_e_edicao(): void
    {
        $this->get(route('produtos.create'))->assertOk()->assertViewIs('produtos.formulario')
            ->assertViewHas('produto', fn ($produto) => ! $produto->exists && $produto->ativo);
        $dados = ['codigo' => 'FORM-1', 'nome' => 'Descrição inicial', 'tipo_produto' => 'tampo', 'valor_referencia' => '10.50', 'ativo' => 1];
        $this->post(route('produtos.store'), $dados)->assertSessionHasNoErrors()->assertRedirect();
        $produto = Produto::where('codigo', 'FORM-1')->firstOrFail();
        $this->get(route('produtos.edit', $produto))->assertOk()->assertViewIs('produtos.formulario')
            ->assertSee('Descrição inicial')->assertSee('value="PUT"', false);
        $this->put(route('produtos.update', $produto), [...$dados, 'nome' => 'Descrição atualizada', 'ativo' => 0])->assertSessionHasNoErrors();
        $this->assertSame('Descrição atualizada', $produto->fresh()->nome);
        $this->assertFalse($produto->fresh()->ativo);

        $this->get(route('setores.create'))->assertOk()->assertViewIs('setores.formulario');
        $this->post(route('setores.store'), ['nome' => 'Inspeção', 'descricao' => 'Descrição do setor'])->assertSessionHasNoErrors();
        $setor = Setor::where('nome', 'Inspeção')->firstOrFail();
        $this->get(route('setores.edit', $setor))->assertOk()->assertViewIs('setores.formulario')
            ->assertSee('Descrição do setor')->assertSee('value="PUT"', false);
        $this->put(route('setores.update', $setor), ['nome' => 'Inspeção final', 'descricao' => 'Descrição atualizada'])->assertSessionHasNoErrors();
        $this->assertSame('Inspeção final', $setor->fresh()->nome);
    }

    public function test_entrada_direciona_ao_painel_e_perfil_nao_depende_de_verificacao_email(): void
    {
        $this->get('/')->assertRedirect(route('dashboard'));
        $this->get(route('profile.edit'))->assertOk()->assertDontSee('send-verification');
        $this->get('/verify-email')->assertNotFound();
        $this->post(route('logout'));
        $this->get('/')->assertRedirect(route('login'));
    }
}
