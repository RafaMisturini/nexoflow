<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GerenteTest extends TestCase
{
    use RefreshDatabase { refreshDatabase as private refreshIsolatedDatabase; }

    public function refreshDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') throw new \RuntimeException('Testes exigem SQLite em memória.');
        $this->refreshIsolatedDatabase();
    }

    private function dados(): array
    {
        return ['name' => 'Novo gerente', 'email' => 'novo@example.test', 'password' => 'senha-segura-123', 'password_confirmation' => 'senha-segura-123'];
    }

    public function test_gerente_cria_conta_com_hash_sem_trocar_sua_sessao(): void
    {
        $gerente = User::factory()->create(['perfil' => 'gerente', 'ativo' => true]);
        $this->actingAs($gerente);
        $this->get(route('gerentes.index'))->assertOk()->assertSee('Novo gerente');
        $this->get(route('gerentes.create'))->assertOk()->assertSee('Confirmar senha');
        $this->post(route('gerentes.store'), [...$this->dados(), 'email' => ' NOVO@EXAMPLE.TEST ', 'perfil' => 'embalador', 'ativo' => false])
            ->assertSessionHasNoErrors()->assertRedirect(route('gerentes.index'));
        $novo = User::where('email', 'novo@example.test')->firstOrFail();
        $this->assertSame('gerente', $novo->perfil);
        $this->assertTrue($novo->ativo);
        $this->assertTrue(Hash::check('senha-segura-123', $novo->password));
        $this->assertAuthenticatedAs($gerente);
        $this->assertNull($novo->colaborador);
        $this->get(route('gerentes.index'))->assertSee('novo@example.test')->assertDontSee('senha-segura-123');
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $novo->email, 'password' => 'senha-segura-123'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($novo);
    }

    public function test_rejeita_email_duplicado_invalido_e_senha_sem_confirmacao(): void
    {
        $gerente = User::factory()->create(['perfil' => 'gerente', 'ativo' => true]);
        $this->actingAs($gerente);
        $this->post(route('gerentes.store'), [...$this->dados(), 'email' => $gerente->email])->assertSessionHasErrors('email');
        $this->post(route('gerentes.store'), [...$this->dados(), 'email' => 'invalido'])->assertSessionHasErrors('email');
        $this->post(route('gerentes.store'), [...$this->dados(), 'password_confirmation' => 'outra-senha'])->assertSessionHasErrors('password');
        $this->post(route('gerentes.store'), [...$this->dados(), 'password' => '123', 'password_confirmation' => '123'])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_outros_perfis_e_gerente_inativo_nao_podem_acessar_ou_criar(): void
    {
        foreach ([['lider', true], ['embalador', true], ['gerente', false]] as [$perfil, $ativo]) {
            $this->actingAs(User::factory()->create(compact('perfil', 'ativo')));
            $this->get(route('gerentes.index'))->assertForbidden();
            $this->get(route('gerentes.create'))->assertForbidden();
            $this->post(route('gerentes.store'), $this->dados())->assertForbidden();
        }
        $this->assertDatabaseMissing('users', ['email' => 'novo@example.test']);
    }
}
