<?php

namespace Tests\Feature;

use App\Models\Colaborador;
use App\Models\Producao;
use App\Models\Setor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProducaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-03 12:00:00', 'America/Sao_Paulo'));
    }

    private function usuario(string $perfil = 'embalador', bool $ativo = true): User
    {
        return User::create(['name' => 'Usuário '.uniqid(), 'email' => uniqid().'@example.com',
            'password' => 'password', 'perfil' => $perfil, 'ativo' => $ativo]);
    }

    private function dados(): array
    {
        $setor = Setor::create(['nome' => 'Acabamento']);
        $colaborador = Colaborador::create(['nome' => 'Colaborador de teste', 'sigla' => uniqid(), 'setor_id' => $setor->id, 'ativo' => true]);

        return ['colaborador_id' => $colaborador->id, 'tipo_produto' => 'cuba', 'dias_equivalentes' => '1.0', 'quantidade' => 25, 'data_producao' => today()->format('Y-m-d')];
    }

    public function test_novo_lancamento_aceita_apenas_colaborador_do_acabamento(): void
    {
        $dados = $this->dados();
        $outro = Colaborador::create(['nome' => 'Pessoa da Embalagem', 'sigla' => 'OUT', 'ativo' => true,
            'setor_id' => Setor::create(['nome' => 'Embalagem'])->id]);
        $this->actingAs($this->usuario())->get(route('producoes.create'))->assertOk()
            ->assertSee('Colaborador de teste')->assertDontSee($outro->nome);
        $this->post(route('producoes.store'), [...$dados, 'colaborador_id' => $outro->id])
            ->assertSessionHasErrors('colaborador_id');
        $this->assertDatabaseCount('producoes', 0);
    }

    public function test_data_futura_e_bloqueada_quando_utc_ja_esta_no_dia_seguinte(): void
    {
        $this->travelTo(Carbon::parse('2026-11-18 00:30:00', 'UTC'));
        $dados = $this->dados();
        $this->actingAs($this->usuario())->get(route('producoes.create'))
            ->assertOk()->assertSee('max="2026-11-17"', false)->assertSee('value="2026-11-17"', false);
        $this->post(route('producoes.store'), [...$dados, 'data_producao' => '2026-11-18'])
            ->assertSessionHasErrors('data_producao');
        $this->assertDatabaseCount('producoes', 0);
        $this->post(route('producoes.store'), [...$dados, 'data_producao' => '2026-11-17'])
            ->assertSessionHasNoErrors();
        $registro = Producao::sole();
        $this->put(route('producoes.update', $registro), [...$dados, 'data_producao' => '2026-11-18'])
            ->assertSessionHasErrors('data_producao');
        $this->assertSame('2026-11-17', $registro->fresh()->data_producao->format('Y-m-d'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('producoes.index'))->assertRedirect(route('login'));
        $this->get(route('producoes.create'))->assertRedirect(route('login'));
        $this->post(route('producoes.store'), [])->assertRedirect(route('login'));
    }

    public function test_managers_and_packers_can_register_with_automatic_author(): void
    {
        foreach (['gerente', 'embalador'] as $perfil) {
            $user = $this->usuario($perfil);
            $dados = $this->dados();
            $this->actingAs($user)->get(route('producoes.create'))->assertOk()->assertSee($user->name);
            $this->post(route('producoes.store'), [...$dados, 'usuario_id' => 999999])
                ->assertSessionHasNoErrors()->assertRedirect(route('producoes.index'));
            $registro = Producao::where('usuario_id', $user->id)->firstOrFail();
            $this->assertSame($dados['data_producao'], $registro->data_producao->format('Y-m-d'));
            $this->assertSame($dados['quantidade'], $registro->quantidade);
            $this->assertSame($dados['colaborador_id'], $registro->colaborador_id);
            $this->assertSame($dados['tipo_produto'], $registro->tipo_produto);
        }
    }

    public function test_packers_only_list_and_edit_their_own_records(): void
    {
        $user = $this->usuario();
        $other = $this->usuario();
        $own = Producao::create([...$this->dados(), 'usuario_id' => $user->id]);
        $foreign = Producao::create([...$this->dados(), 'usuario_id' => $other->id]);
        $this->actingAs($user)->get(route('producoes.index'))->assertOk()
            ->assertViewHas('producoes', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $own->id);
        $this->get(route('producoes.edit', $own))->assertOk();
        $this->get(route('producoes.edit', $foreign))->assertForbidden();
        $this->put(route('producoes.update', $foreign), ['quantidade' => 90])->assertForbidden();
        $this->assertSame(25, $foreign->fresh()->quantidade);
    }

    public function test_managers_can_edit_team_records_and_leaders_only_consult(): void
    {
        $author = $this->usuario();
        $dados = $this->dados();
        $producao = Producao::create([...$dados, 'usuario_id' => $author->id]);
        $editor = $this->usuario('gerente');
        $this->actingAs($editor)->get(route('producoes.index'))->assertOk()->assertSee($author->name);
        $this->get(route('producoes.edit', $producao))->assertOk();
        $this->put(route('producoes.update', $producao), [...$dados, 'quantidade' => 70, 'usuario_id' => $editor->id, 'justificativa' => 'Conferência das peças', 'versao' => app(\App\Services\DesempenhoService::class)->versao($producao->fresh(), 'producao_correcao')])
            ->assertSessionHasNoErrors()->assertRedirect(route('producoes.index'));
        $this->actingAs($this->usuario('lider'))->get(route('producoes.index'))->assertOk()->assertDontSee('+ Registrar produção');
        $this->get(route('producoes.create'))->assertForbidden();
        $this->post(route('producoes.store'), $dados)->assertForbidden();
        $this->get(route('producoes.edit', $producao))->assertForbidden();
        $this->put(route('producoes.update', $producao), [...$dados, 'quantidade' => 90])->assertForbidden();
        $this->assertDatabaseHas('producoes', ['id' => $producao->id, 'quantidade' => 70, 'usuario_id' => $author->id]);
    }

    public function test_inactive_users_cannot_access_any_production_action(): void
    {
        $producao = Producao::create([...$this->dados(), 'usuario_id' => $this->usuario()->id]);
        foreach (['gerente', 'lider', 'embalador'] as $perfil) {
            $this->actingAs($this->usuario($perfil, false));
            $this->get(route('producoes.index'))->assertForbidden();
            $this->get(route('producoes.create'))->assertForbidden();
            $this->post(route('producoes.store'), [])->assertForbidden();
            $this->get(route('producoes.edit', $producao))->assertForbidden();
            $this->put(route('producoes.update', $producao), [])->assertForbidden();
        }
    }

    public function test_invalid_input_does_not_create_records(): void
    {
        $this->actingAs($this->usuario());
        $dados = $this->dados();
        foreach (['colaborador_id' => [0, 'abc'], 'tipo_produto' => ['outro'],
            'quantidade' => [-1, 1.5, 4294967296],
            'data_producao' => ['invalida', '2026-02-30', today()->addDay()->format('Y-m-d')]] as $campo => $valores) {
            foreach ($valores as $valor) {
                $this->post(route('producoes.store'), [...$dados, $campo => $valor])->assertSessionHasErrors($campo);
            }
        }
        $this->post(route('producoes.store'), [])->assertSessionHasErrors(['colaborador_id', 'tipo_produto', 'quantidade', 'data_producao']);
        Colaborador::findOrFail($dados['colaborador_id'])->update(['ativo' => false]);
        $this->post(route('producoes.store'), $dados)->assertSessionHasErrors('colaborador_id');
        $this->assertDatabaseCount('producoes', 0);
    }

    public function test_owner_can_update_and_preserve_original_inactive_collaborator(): void
    {
        $user = $this->usuario();
        $dados = $this->dados();
        $producao = Producao::create([...$dados, 'usuario_id' => $user->id]);
        Colaborador::findOrFail($dados['colaborador_id'])->update(['ativo' => false]);
        $other = $this->dados();
        Colaborador::findOrFail($other['colaborador_id'])->update(['ativo' => false]);
        $this->actingAs($user)->get(route('producoes.edit', $producao))->assertOk()->assertSee('inativo');
        $this->put(route('producoes.update', $producao), [...$dados, 'quantidade' => -1])->assertSessionHasErrors('quantidade');
        $this->put(route('producoes.update', $producao), [...$dados, 'colaborador_id' => $other['colaborador_id']])->assertSessionHasErrors('colaborador_id');
        $this->put(route('producoes.update', $producao), [...$dados, 'quantidade' => 40, 'justificativa' => 'Conferência das peças', 'versao' => app(\App\Services\DesempenhoService::class)->versao($producao->fresh(), 'producao_correcao')])->assertSessionHasNoErrors();
        $this->assertSame(40, $producao->fresh()->quantidade);
    }

    public function test_empty_list_pagination_dashboard_and_missing_record(): void
    {
        $user = $this->usuario('gerente');
        $this->actingAs($user)->get(route('producoes.index'))->assertOk()->assertSee('Nenhuma produção registrada.');
        $this->get(route('producoes.create'))->assertOk()->assertSee('Não há colaboradores ativos.');
        $dados = $this->dados();
        for ($i = 0; $i < 16; $i++) {
            Producao::create([...$dados, 'usuario_id' => $user->id]);
        }
        $this->get(route('producoes.index'))->assertOk()->assertViewHas('producoes', fn ($rows) => $rows->count() === 15 && $rows->total() === 16);
        $this->get(route('producoes.index', ['page' => 2]))->assertOk()->assertViewHas('producoes', fn ($rows) => $rows->count() === 1);
        $this->get(route('dashboard'))->assertOk()->assertViewHas('producaoHoje', 400);
        $this->get(route('producoes.edit', 999999))->assertNotFound();
    }

    public function test_correcao_exige_motivo_registra_resumo_e_bloqueia_tela_desatualizada(): void
    {
        $autor = $this->usuario();
        $dados = $this->dados();
        $this->actingAs($autor)->post(route('producoes.store'), $dados)->assertSessionHasNoErrors();
        $registro = Producao::sole();
        $this->actingAs($this->usuario('gerente'));
        $versao = $this->get(route('producoes.edit', $registro))->assertOk()->viewData('versao');
        $correcao = [...$dados, 'quantidade' => 45, 'versao' => $versao];
        $this->put(route('producoes.update', $registro), $correcao)->assertSessionHasErrors('justificativa');
        $this->assertSame(25, $registro->fresh()->quantidade);
        $correcao['justificativa'] = 'Conferência da contagem';
        $this->put(route('producoes.update', $registro), $correcao)->assertSessionHasNoErrors();
        $evento = \App\Models\DesempenhoHistorico::where('tipo', 'producao_correcao')->sole();
        $this->assertSame('Quantidade: 45.', $evento->depois['resumo']);
        $this->assertNull($evento->antes);
        $this->assertSame($autor->id, $registro->fresh()->usuario_id);
        $this->get(route('producoes.edit', $registro))->assertOk()->assertSee('Conferência da contagem');
        $this->put(route('producoes.update', $registro), [...$correcao, 'quantidade' => 60])->assertSessionHasErrors('versao');
        $this->assertSame(45, $registro->fresh()->quantidade);
        $this->actingAs($autor)->withSession(['_old_input' => []])->get(route('producoes.edit', $registro))->assertOk()
            ->assertDontSee('Histórico de correções')->assertDontSee('Conferência da contagem')
            ->assertViewHas('historicos', fn ($historicos) => $historicos->isEmpty());
    }

    public function test_gerente_inicia_nos_ultimos_30_dias_e_pode_buscar_outro_periodo(): void
    {
        $autor = $this->usuario();
        $dados = $this->dados();
        foreach (['2026-10-04', '2026-10-05', '2026-11-03'] as $data) {
            Producao::create([...$dados, 'data_producao' => $data, 'usuario_id' => $autor->id]);
        }
        $this->actingAs($this->usuario('gerente'))->get(route('producoes.index'))->assertOk()
            ->assertSee('Filtrar produção por período')->assertViewHas('producoes', fn ($rows) => $rows->total() === 2)
            ->assertViewHas('filtros', fn ($f) => $f['inicio'] === '2026-10-05' && $f['fim'] === '2026-11-03');
        $this->get(route('producoes.index', ['inicio' => '2026-10-04', 'fim' => '2026-10-04']))->assertOk()
            ->assertViewHas('producoes', fn ($rows) => $rows->total() === 1 && $rows->first()->data_producao->format('Y-m-d') === '2026-10-04');
        $this->get(route('producoes.index', ['inicio' => '2026-11-03', 'fim' => '2026-10-04']))->assertSessionHasErrors('fim');
    }

    public function test_filtro_do_gerente_nao_altera_consulta_do_embalador_ou_lider(): void
    {
        $autor = $this->usuario();
        $dados = $this->dados();
        Producao::create([...$dados, 'data_producao' => '2026-09-01', 'usuario_id' => $autor->id]);
        Producao::create([...$dados, 'usuario_id' => $this->usuario()->id]);
        $this->actingAs($autor)->get(route('producoes.index', ['inicio' => '2026-11-01', 'fim' => '2026-11-03']))
            ->assertOk()->assertDontSee('Filtrar produção por período')->assertViewHas('producoes', fn ($rows) => $rows->total() === 1);
        $this->actingAs($this->usuario('lider'))->get(route('producoes.index'))->assertOk()
            ->assertDontSee('Filtrar produção por período')->assertViewHas('producoes', fn ($rows) => $rows->total() === 2);
    }

    public function test_paginacao_do_gerente_preserva_periodo_e_rejeita_datas_invalidas(): void
    {
        $dados = $this->dados();
        $autor = $this->usuario();
        for ($i = 0; $i < 16; $i++) Producao::create([...$dados, 'usuario_id' => $autor->id]);
        $this->actingAs($this->usuario('gerente'))->get(route('producoes.index', ['inicio' => '2026-11-01', 'fim' => '2026-11-03']))
            ->assertOk()->assertViewHas('producoes', fn ($rows) => $rows->total() === 16 && str_contains($rows->url(2), 'inicio=2026-11-01') && str_contains($rows->url(2), 'fim=2026-11-03'));
        $this->get(route('producoes.index', ['inicio' => 'inválida']))->assertSessionHasErrors('inicio');
        $this->get(route('producoes.index', ['fim' => '2026-11-04']))->assertSessionHasErrors('fim');
    }

    public function test_gerente_filtra_colaborador_inclusive_excluido_sem_misturar_outros_lancamentos(): void
    {
        $autor = $this->usuario();
        $dados = $this->dados();
        $pessoa = Colaborador::findOrFail($dados['colaborador_id']);
        for ($i = 0; $i < 16; $i++) Producao::create([...$dados, 'usuario_id' => $autor->id]);
        Producao::create([...$this->dados(), 'usuario_id' => $autor->id]);
        Producao::create([...$dados, 'data_producao' => '2026-09-01', 'usuario_id' => $autor->id]);
        $pessoa->delete();
        $this->actingAs($this->usuario('gerente'))->get(route('producoes.index', [
            'inicio' => '2026-11-01', 'fim' => '2026-11-03', 'colaborador_id' => $pessoa->id,
        ]))->assertOk()->assertSee('(excluído)')
            ->assertViewHas('producoes', fn ($rows) => $rows->total() === 16
                && $rows->every(fn ($p) => $p->colaborador_id === $pessoa->id)
                && str_contains($rows->url(2), 'colaborador_id='.$pessoa->id));
        $this->get(route('producoes.index', ['colaborador_id' => 'inválido']))->assertSessionHasErrors('colaborador_id');
        $this->actingAs($autor)->get(route('producoes.index', ['colaborador_id' => $pessoa->id]))
            ->assertOk()->assertViewHas('producoes', fn ($rows) => $rows->total() === 18);
    }

    public function test_dias_trabalhados_obrigatorios(): void
    {
        $dados = $this->dados();
        $this->actingAs($this->usuario());
        foreach ([null, '', '0.25', '2'] as $valor) {
            $this->post(route('producoes.store'), [...$dados, 'dias_equivalentes' => $valor])
                ->assertSessionHasErrors('dias_equivalentes');
        }
        $this->assertDatabaseCount('producoes', 0);
        foreach (['0.5', '1.0'] as $valor) {
            $this->post(route('producoes.store'), [...$dados, 'dias_equivalentes' => $valor])
                ->assertSessionHasNoErrors();
        }
    }
}
