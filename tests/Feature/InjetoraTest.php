<?php

namespace Tests\Feature;

use App\Models\Colaborador;
use App\Models\MetaSetor;
use App\Models\DesempenhoHistorico;
use App\Models\Producao;
use App\Models\ProducaoInjetora;
use App\Models\Produto;
use App\Models\Setor;
use App\Models\User;
use App\Services\PremiacaoService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InjetoraTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as private refreshIsolatedDatabase;
    }

    public function refreshDatabase(): void
    {
        // Refuse to run this destructive testing trait against any persistent database.
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || config('database.connections.sqlite.url')) {
            throw new \LogicException('Use phpunit.xml: os testes exigem SQLite em memória.');
        }
        $this->refreshIsolatedDatabase();
    }

    private User $lider;

    private Produto $modelo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-01 15:00:00', 'America/Sao_Paulo'));
        $this->lider = $this->usuario('lider', true, true);
        $this->modelo = Produto::create(['codigo' => '44', 'nome' => 'Modelo de teste 44', 'tipo_produto' => 'cuba', 'valor_referencia' => 10, 'ativo' => true]);
        $this->actingAs($this->lider);
    }

    private function usuario(string $perfil, bool $ativo = true, bool $permitido = false): User
    {
        $u = User::create(['name' => 'Pessoa '.uniqid(), 'email' => uniqid().'@example.com', 'password' => 'password', 'perfil' => $perfil, 'ativo' => $ativo]);

        if ($perfil === 'lider' && $permitido) {
            $setor = Setor::firstOrCreate(['nome' => 'Produção']);
            $colaborador = Colaborador::create(['nome' => $u->name, 'sigla' => uniqid(), 'setor_id' => $setor->id, 'ativo' => $ativo]);
            $colaborador->usuario_id = $u->id;
            $colaborador->save();
        }

        return $u;
    }

    private function dados(array $extra = []): array
    {
        return array_replace(['produto_id' => $this->modelo->id, 'data_producao' => '2026-10-20', 'quantidade' => 80], $extra);
    }

    public function test_authorized_leader_can_record_model_day_and_snapshot_with_audit(): void
    {
        $this->get(route('injetora.create'))->assertOk()->assertSee($this->modelo->codigo);
        $this->post(route('injetora.store'), $this->dados(['usuario_id' => 999, 'descricao_modelo' => 'Inventado']))->assertSessionHasNoErrors()->assertRedirect(route('injetora.index'));
        $r = ProducaoInjetora::firstOrFail();
        $this->assertSame($this->lider->id, $r->usuario_id);
        $this->assertSame('Modelo de teste 44', $r->descricao_modelo);
        $this->assertSame('44', $r->codigo_modelo);
        $this->modelo->update(['nome' => 'Nome novo', 'codigo' => 'NOVO']);
        $this->get(route('injetora.index'))->assertOk()->assertSee('44');
        $this->assertSame('Modelo de teste 44', $r->fresh()->descricao_modelo);
        $this->assertDatabaseCount('desempenho_historicos', 1);
        $this->assertNull(DesempenhoHistorico::first()->antes);
    }

    public function test_filters_combine_and_total_includes_other_pages_and_inactive_history(): void
    {
        foreach (range(1, 25) as $dia) {
            $this->post(route('injetora.store'), $this->dados(['data_producao' => sprintf('2026-10-%02d', $dia), 'quantidade' => 10]))->assertSessionHasNoErrors();
        }
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2025-10-20', 'quantidade' => 50]))->assertSessionHasNoErrors();
        $outro = Produto::create(['codigo' => '50', 'nome' => 'Outro modelo', 'tipo_produto' => 'tampo', 'valor_referencia' => 20, 'ativo' => true]);
        $this->post(route('injetora.store'), $this->dados(['produto_id' => $outro->id, 'quantidade' => 70]))->assertSessionHasNoErrors();
        $this->get(route('injetora.index'))->assertOk()->assertViewHas('total', 300)->assertViewHas('registros', fn ($r) => $r->count() === 20 && $r->total() === 24);
        $this->modelo->update(['ativo' => false]);
        $this->get(route('injetora.index', ['produto_id' => $this->modelo->id, 'dia' => 20, 'mes' => 10, 'ano' => 2026]))->assertOk()->assertViewHas('total', 10)->assertSee('(inativo)');
        $this->get(route('injetora.index', ['dia' => 20, 'mes' => 10]))->assertViewHas('total', 80);
        $this->get(route('injetora.index', ['ano' => 2025]))->assertViewHas('total', 50);
        $this->get(route('injetora.index', ['mes' => 9]))->assertViewHas('total', 0)->assertSee('Nenhum registro');
        foreach (['dia' => 32, 'mes' => 13, 'ano' => 1999, 'produto_id' => 99999] as $campo => $valor) {
            $this->get(route('injetora.index', [$campo => $valor]))->assertSessionHasErrors($campo);
        }
    }

    public function test_duplicate_invalid_future_and_inactive_models_are_rejected(): void
    {
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasErrors('produto_id');
        foreach ([-1, 1.5, 4294967296] as $quantidade) {
            $this->post(route('injetora.store'), $this->dados(['quantidade' => $quantidade]))->assertSessionHasErrors('quantidade');
        }
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-11-02']))->assertSessionHasErrors('data_producao');
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-02-30']))->assertSessionHasErrors('data_producao');
        $this->modelo->update(['ativo' => false]);
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasErrors('produto_id');
        $this->assertDatabaseCount('producoes_injetora', 1);
    }

    public function test_correction_requires_author_reason_and_version_and_preserves_identity(): void
    {
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
        $r = ProducaoInjetora::firstOrFail();
        $v = $this->get(route('injetora.edit', $r))->assertOk()->viewData('versao');
        $d = ['quantidade' => 99, 'versao' => $v, 'justificativa' => 'Correção após contagem das peças.', 'data_producao' => '2026-10-21', 'produto_id' => 999, 'usuario_id' => 999];
        $this->put(route('injetora.update', $r), array_replace($d, ['justificativa' => '']))->assertSessionHasErrors('justificativa');
        $this->put(route('injetora.update', $r), $d)->assertSessionHasNoErrors();
        $this->put(route('injetora.update', $r), $d)->assertSessionHasErrors('versao');
        $r->refresh();
        $this->assertSame(99, $r->quantidade);
        $this->assertSame('2026-10-20', $r->data_producao->toDateString());
        $this->assertSame($this->modelo->id, $r->produto_id);
        $this->assertSame($this->lider->id, $r->usuario_id);
        $h = DesempenhoHistorico::latest('id')->first();
        $this->assertSame(80, $h->antes['quantidade']);
        $this->assertSame(99, $h->depois['quantidade']);
        $this->actingAs($this->usuario('lider', true, true));
        $this->get(route('injetora.edit', $r))->assertForbidden();
        $this->put(route('injetora.update', $r), $d)->assertForbidden();
    }

    public function test_production_leader_has_automatic_access_without_manual_grant(): void
    {
        $lider = $this->usuario('lider');
        $this->actingAs($lider)->get(route('injetora.index'))->assertForbidden();
        $colaborador = Colaborador::create(['nome' => 'Líder de teste', 'sigla' => uniqid(), 'setor_id' => Setor::firstOrCreate(['nome' => 'Produção'])->id, 'ativo' => true]);
        $colaborador->usuario_id = $lider->id;
        $colaborador->save();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('users', 'lider_producao'));
        $this->get(route('injetora.index'))->assertOk()->assertSee('Registrar produção');
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
        $colaborador->update(['setor_id' => Setor::create(['nome' => 'Acabamento'])->id]);
        $this->get(route('injetora.index'))->assertForbidden();
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-10-21']))->assertForbidden();
        $colaborador->update(['setor_id' => Setor::where('nome', 'Produção')->firstOrFail()->id]);
        $this->get(route('injetora.create'))->assertOk();
        $colaborador->update(['ativo' => false]);
        $this->get(route('injetora.create'))->assertForbidden();
    }

    public function test_only_active_managers_or_linked_production_leaders_can_register(): void
    {
        foreach ([['gerente', true, true, 200], ['lider', true, false, 403], ['embalador', true, true, 403], ['lider', false, true, 403]] as [$perfil, $ativo, $permitido, $status]) {
            $this->actingAs($this->usuario($perfil, $ativo, $permitido));
            $this->get(route('injetora.index'))->assertStatus($status);
            $this->get(route('injetora.create'))->assertStatus($status);
            if ($status === 200) {
                $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
            } else {
                $this->post(route('injetora.store'), $this->dados())->assertForbidden();
            }
        }
        $u = $this->usuario('lider');
        $this->assertFalse($u->podeRegistrarInjetora());
    }

    public function test_zero_quantity_and_sao_paulo_midnight_boundary(): void
    {
        $this->travelTo(Carbon::parse('2026-11-02 01:30:00', 'UTC'));
        $this->get(route('injetora.create'))->assertOk()->assertViewHas('hoje', '2026-11-01');
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-11-01', 'quantidade' => 0]))->assertSessionHasNoErrors();
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-11-02']))->assertSessionHasErrors('data_producao');
        $this->assertSame(0, ProducaoInjetora::sole()->quantidade);
    }

    public function test_manager_consults_history_without_correcting_another_authors_record(): void
    {
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
        $registro = ProducaoInjetora::sole();
        $versao = $this->get(route('injetora.edit', $registro))->viewData('versao');
        $this->put(route('injetora.update', $registro), ['quantidade' => 85, 'versao' => $versao, 'justificativa' => 'Contagem revisada com a produção.'])->assertSessionHasNoErrors();
        $this->modelo->update(['ativo' => false, 'nome' => 'Descrição atual alterada']);
        $this->get(route('injetora.show', $registro))->assertForbidden();
        $this->get(route('injetora.edit', $registro))->assertOk()->assertDontSee('Contagem revisada')
            ->assertViewHas('historicos', fn ($historicos) => $historicos->isEmpty());
        $this->get(route('injetora.index', ['data' => '2026-10-20']))->assertOk()
            ->assertDontSee(route('injetora.show', $registro).'"', false);
        $this->actingAs($this->usuario('gerente'));
        $this->get(route('injetora.show', $registro))->assertOk()->assertSee($registro->codigo_modelo)->assertDontSee('Modelo de teste 44')->assertSee('Contagem revisada')->assertSee('80')->assertSee('85');
        $this->get(route('injetora.edit', $registro))->assertForbidden();
        $this->put(route('injetora.update', $registro), [])->assertForbidden();
        $this->assertSame(85, $registro->fresh()->quantidade);
    }

    public function test_stale_form_remains_stale_after_validation_redirect(): void
    {
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
        $registro = ProducaoInjetora::sole();
        $versao = $this->get(route('injetora.edit', $registro))->viewData('versao');
        $dados = ['quantidade' => 90, 'versao' => $versao, 'justificativa' => 'Primeira conferência do total.'];
        $this->put(route('injetora.update', $registro), $dados)->assertSessionHasNoErrors();
        $this->from(route('injetora.edit', $registro))->put(route('injetora.update', $registro), [...$dados, 'quantidade' => 100])->assertSessionHasErrors('versao');
        $resposta = $this->get(route('injetora.edit', $registro))->assertOk();
        $resposta->assertSee('name="versao" value="'.$versao.'"', false);
        $this->put(route('injetora.update', $registro), [...$dados, 'quantidade' => 100])->assertSessionHasErrors('versao');
        $this->assertSame(90, $registro->fresh()->quantidade);
        $this->assertSame(2, DesempenhoHistorico::where('tipo', 'injetora')->count());
    }

    public function test_pagination_preserves_filters_and_clear_restores_total(): void
    {
        foreach (range(1, 25) as $dia) {
            $this->post(route('injetora.store'), $this->dados(['data_producao' => sprintf('2026-10-%02d', $dia), 'quantidade' => 10]))->assertSessionHasNoErrors();
        }
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-09-20', 'quantidade' => 70]))->assertSessionHasNoErrors();
        $filtros = ['mes' => 10, 'ano' => 2026, 'produto_id' => $this->modelo->id];
        $pagina = $this->get(route('injetora.index', $filtros))->assertOk()->assertViewHas('total', 250);
        $url = $pagina->viewData('registros')->nextPageUrl();
        $this->assertStringContainsString('mes=10', $url);
        $this->assertStringContainsString('produto_id=', $url);
        $this->get($url)->assertOk()->assertViewHas('total', 250)->assertViewHas('registros', fn ($r) => $r->count() === 5);
        $pagina->assertSee('href="'.route('injetora.index').'"', false);
        $this->get(route('injetora.index'))->assertViewHas('total', 230);
        foreach (['produto_id' => $this->modelo->id, 'dia' => 20, 'mes' => 10, 'ano' => 2026] as $campo => $valor) {
            $this->get(route('injetora.index', [$campo => $valor]))->assertOk();
        }
    }

    public function test_calendar_filter_and_daily_summary_use_all_filtered_records(): void
    {
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-10-01', 'quantidade' => 100]))->assertSessionHasNoErrors();
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-10-02', 'quantidade' => 200]))->assertSessionHasNoErrors();
        $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-09-30', 'quantidade' => 900]))->assertSessionHasNoErrors();
        $mes = $this->get(route('injetora.index', ['mes' => 10, 'ano' => 2026]))->assertOk()
            ->assertSee('calendario_periodo', false)->assertDontSee('id="filtro_mes"', false)->assertDontSee('id="filtro_ano"', false)->assertSee('Resumo por dia')
            ->assertViewHas('total', 300)->assertViewHas('diasComLancamento', 2)->assertViewHas('modelosComProducao', 1);
        $this->assertEquals(150, $mes->viewData('mediaDiaria'));
        $this->assertCount(2, $mes->viewData('resumoDiario'));
        $data = $this->get(route('injetora.index', ['data' => '2026-10-01', 'mes' => 9, 'ano' => 2025, 'produto_id' => $this->modelo->id]))
            ->assertOk()->assertViewHas('total', 100)->assertViewHas('diasComLancamento', 1);
        $this->assertSame(10, $data->viewData('f')['mes']);
        $this->assertSame(2026, $data->viewData('f')['ano']);
        $this->get(route('injetora.index', ['data' => '2026-02-30']))->assertSessionHasErrors('data');
    }

    public function test_legacy_manual_grant_cannot_bypass_sector_and_audit_is_preserved(): void
    {
        $gerente = $this->usuario('gerente');
        $alvo = $this->usuario('lider');
        DesempenhoHistorico::create(['tipo' => 'injetora_permissao', 'registro_id' => $alvo->id, 'usuario_id' => $gerente->id,
            'justificativa' => 'Autorização manual histórica preservada.', 'antes' => null, 'depois' => ['nome' => $alvo->name]]);
        $this->actingAs($alvo)->get(route('injetora.index'))->assertForbidden();
        $this->actingAs($gerente)->get(route('injetora.index'))->assertOk()->assertSee('Acesso automático')->assertDontSee('Autorização manual histórica preservada.');
        $this->post(route('injetora.autorizacoes'), ['usuario_id' => $alvo->id, 'permitir' => 1, 'justificativa' => 'Tentativa pela tela anterior.'])
            ->assertRedirect(route('injetora.index'))->assertSessionHas('error');
        $this->assertDatabaseCount('desempenho_historicos', 1);
        $this->assertFalse($alvo->fresh()->podeRegistrarInjetora());
    }

    public function test_guest_and_non_authorized_users_cannot_see_history_or_administer_access(): void
    {
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
        $registro = ProducaoInjetora::sole();
        auth()->logout();
        $this->get(route('injetora.index'))->assertRedirect(route('login'));
        $this->get(route('injetora.show', $registro))->assertRedirect(route('login'));
        $this->post(route('injetora.store'), [])->assertRedirect(route('login'));
        foreach ([$this->usuario('lider'), $this->usuario('gerente', false), $this->usuario('embalador')] as $usuario) {
            $this->actingAs($usuario);
            $this->get(route('injetora.show', $registro))->assertForbidden();
            $this->post(route('injetora.autorizacoes'), [])->assertForbidden();
            $this->get(route('dashboard'))->assertOk()->assertDontSee('Produção da injetora');
        }
    }

    public function test_validation_and_no_op_correction_do_not_create_audit_entries(): void
    {
        $this->post(route('injetora.store'), [])->assertSessionHasErrors(['produto_id', 'data_producao', 'quantidade']);
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
        $registro = ProducaoInjetora::sole();
        $versao = $this->get(route('injetora.edit', $registro))->viewData('versao');
        $dados = ['quantidade' => 80, 'versao' => $versao, 'justificativa' => 'Conferência sem alteração de total.'];
        $this->put(route('injetora.update', $registro), $dados)->assertSessionHasErrors('quantidade');
        $this->assertSame(1, DesempenhoHistorico::where('tipo', 'injetora')->count());
    }

    public function test_failed_audit_rolls_back_quantity_and_new_registration(): void
    {
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
        $registro = ProducaoInjetora::sole();
        $versao = $this->get(route('injetora.edit', $registro))->viewData('versao');
        DesempenhoHistorico::creating(fn () => throw new \RuntimeException('Falha simulada da auditoria'));
        try {
            $this->put(route('injetora.update', $registro), ['quantidade' => 90, 'versao' => $versao, 'justificativa' => 'Conferência da quantidade final.'])->assertStatus(500);
            $this->assertSame(80, $registro->fresh()->quantidade);
            $this->post(route('injetora.store'), $this->dados(['data_producao' => '2026-10-21']))->assertStatus(500);
            $this->assertDatabaseCount('producoes_injetora', 1);
        } finally {
            DesempenhoHistorico::flushEventListeners();
        }
    }

    public function test_injector_does_not_change_individual_production_or_acabamento_award(): void
    {
        $pessoa = Colaborador::create(['nome' => 'Colaborador de teste', 'sigla' => 'CT', 'ativo' => true, 'setor_id' => Setor::create(['nome' => 'Acabamento'])->id]);
        MetaSetor::create(['setor_id' => $pessoa->setor_id, 'usuario_id' => $this->lider->id, 'tipo_produto' => 'cuba', 'meta_diaria' => '100.00', 'inicio' => '2026-10-01', 'justificativa' => 'Meta individual conferida pelo gerente.']);
        Producao::create(['colaborador_id' => $pessoa->id, 'usuario_id' => $this->lider->id, 'tipo_produto' => 'cuba', 'quantidade' => 95, 'data_producao' => '2026-10-20', 'dias_equivalentes' => '1.0']);
        $antes = app(PremiacaoService::class)->calcular($pessoa->id, 10, 2026);
        $this->post(route('injetora.store'), $this->dados(['quantidade' => 10000]))->assertSessionHasNoErrors();
        $depois = app(PremiacaoService::class)->calcular($pessoa->id, 10, 2026);
        $this->assertSame($antes, $depois);
        $this->assertSame(95, $depois['quantidade']);
        $this->assertDatabaseCount('producoes', 1);
        $this->assertDatabaseCount('pontuacoes', 0);
    }

    public function test_unique_index_prevents_direct_duplicate_model_date(): void
    {
        $this->post(route('injetora.store'), $this->dados())->assertSessionHasNoErrors();
        $registro = ProducaoInjetora::sole();
        $this->expectException(UniqueConstraintViolationException::class);
        ProducaoInjetora::create($registro->only(['produto_id', 'usuario_id', 'codigo_modelo', 'descricao_modelo', 'data_producao', 'quantidade']));
    }

    public function test_manager_can_record_and_correct_own_total_with_history(): void
    {
        $gerente = $this->usuario('gerente');
        $this->actingAs($gerente)->get(route('injetora.index'))->assertOk()->assertSee('Registrar produção');
        $this->get(route('injetora.create'))->assertOk();
        $this->post(route('injetora.store'), $this->dados(['usuario_id' => $this->lider->id]))->assertSessionHasNoErrors();
        $registro = ProducaoInjetora::sole();
        $this->assertSame($gerente->id, $registro->usuario_id);
        $versao = $this->get(route('injetora.edit', $registro))->assertOk()->viewData('versao');
        $this->put(route('injetora.update', $registro), ['quantidade' => 90, 'versao' => $versao, 'justificativa' => 'Conferência do total registrado pelo gerente.'])->assertSessionHasNoErrors();
        $this->assertSame(90, $registro->fresh()->quantidade);
        $this->assertSame($gerente->id, $registro->fresh()->usuario_id);
        $this->assertDatabaseCount('desempenho_historicos', 2);
        $this->get(route('injetora.show', $registro))->assertOk()->assertSee('Conferência do total registrado pelo gerente.');
    }

    public function test_sector_matching_ignores_accents_case_and_spaces_but_not_other_sectors(): void
    {
        $colaborador = $this->lider->colaborador()->firstOrFail();
        $setor = $colaborador->setor;
        foreach (['Produção', 'PRODUCAO', '  produção  '] as $nome) {
            $setor->update(['nome' => $nome]);
            $this->get(route('injetora.create'))->assertOk();
            $this->get(route('dashboard'))->assertOk()->assertSee('Produção da injetora');
        }
        $setor->update(['nome' => 'Acabamento']);
        $this->get(route('injetora.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Produção da injetora');
    }

    public function test_periodo_inclusivo_tem_prioridade_sobre_mes_e_ano(): void
    {
        foreach (['2025-12-31', '2026-01-01', '2026-01-02'] as $data) {
            $this->post(route('injetora.store'), $this->dados(['data_producao' => $data, 'quantidade' => 10]))
                ->assertSessionHasNoErrors();
        }
        $this->get(route('injetora.index', ['inicio' => '2025-12-31', 'fim' => '2026-01-01', 'mes' => 10, 'ano' => 2026]))
            ->assertOk()->assertViewHas('total', 20)->assertViewHas('diasComLancamento', 2);
        $this->get(route('injetora.index', ['inicio' => '2026-01-02', 'fim' => '2026-01-01']))
            ->assertSessionHasErrors('fim');
    }
}
