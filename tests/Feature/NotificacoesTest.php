<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificacoesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['perfil' => 'gerente', 'ativo' => true]));
    }

    public function test_confirmacao_de_cadastro_aparece_uma_vez_e_pode_ser_fechada(): void
    {
        $this->post(route('gerentes.store'), ['name' => 'Outra gerente', 'email' => 'outra@example.test',
            'password' => 'senha-segura-123', 'password_confirmation' => 'senha-segura-123'])->assertSessionHasNoErrors();
        $mensagem = session('success');
        $resposta = $this->get(route('gerentes.index'))->assertOk()->assertSee('Ação concluída')->assertSee('Fechar aviso');
        $this->assertSame(1, substr_count($resposta->getContent(), e($mensagem)));
    }

    public function test_erros_sao_anunciados_e_conteudo_dos_avisos_e_escapado(): void
    {
        $this->withSession(['error' => '<script>alert(1)</script>'])->get(route('produtos.index'))
            ->assertOk()->assertSee('Não foi possível concluir')->assertSee('role="alert"', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_exclusao_tem_aviso_vermelho_sem_ser_apresentada_como_erro(): void
    {
        $this->withSession(['success' => 'Lançamento excluído definitivamente.', 'acao' => 'exclusao'])
            ->get(route('produtos.index'))->assertOk()->assertSee('Excluído com sucesso')
            ->assertSee('notificacao--exclusao', false)->assertSee('role="status"', false)
            ->assertDontSee('Não foi possível concluir');
    }

    public function test_atualizacao_do_perfil_tem_confirmacao_legivel_sem_aviso_quando_nao_ha_acao(): void
    {
        $this->get(route('profile.edit'))->assertOk()->assertDontSee('class="notificacoes"', false);
        $this->withSession(['status' => 'profile-updated'])->get(route('profile.edit'))->assertOk()
            ->assertSee('Alterações salvas')->assertSee('Dados da conta atualizados com sucesso.');
    }
}
