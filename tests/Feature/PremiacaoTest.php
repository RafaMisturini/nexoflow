<?php

namespace Tests\Feature;

use App\Models\Colaborador;
use App\Models\MetaSetor;
use App\Models\Pontuacao;
use App\Models\Producao;
use App\Models\Setor;
use App\Models\User;
use App\Services\DesempenhoService;
use App\Services\PremiacaoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PremiacaoTest extends TestCase
{
    use RefreshDatabase;

    private User $gerente;

    private Colaborador $pessoa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 3, 2)->startOfDay());
        $this->gerente = User::create(['name' => 'Gerente', 'email' => 'g@example.com', 'password' => 'password', 'perfil' => 'gerente', 'ativo' => true]);
        $this->pessoa = Colaborador::create(['nome' => 'Pessoa', 'sigla' => 'P', 'ativo' => true, 'setor_id' => Setor::create(['nome' => 'Acabamento'])->id]);
        $this->actingAs($this->gerente);
        MetaSetor::create(['setor_id' => $this->pessoa->setor_id, 'usuario_id' => $this->gerente->id, 'tipo_produto' => 'cuba', 'meta_diaria' => '100.00', 'inicio' => '2026-01-01', 'justificativa' => 'Meta conferida na fonte.']);
    }

    private function producao(string $data = '2026-02-01', int $quantidade = 95, ?string $ct = '1.0', string $tipo = 'cuba'): Producao
    {
        return Producao::create(['colaborador_id' => $this->pessoa->id, 'usuario_id' => $this->gerente->id, 'tipo_produto' => $tipo, 'quantidade' => $quantidade, 'data_producao' => $data, 'dias_equivalentes' => $ct]);
    }

    public function test_apuracao_funciona_sem_tabelas_e_campos_do_fluxo_antigo(): void
    {
        foreach (['metas_producao', 'colaborador_produto_vigencias', 'checklist_configuracoes'] as $tabela) {
            $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable($tabela));
        }
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('pontuacoes', 'configuracao_id'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('users', 'email_verified_at'));
        foreach (['/avaliacoes/create', '/criterios', '/metas/create'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->producao();
        $this->post(route('premiacao.store'), $this->dados())->assertSessionHasNoErrors();
        $this->assertEquals('100.00', Pontuacao::firstOrFail()->pontuacao);
    }

    public function test_tela_exibe_producao_e_dias_mesmo_sem_meta_sem_liberar_pontuacao(): void
    {
        MetaSetor::query()->delete();
        $this->producao(quantidade: 50);
        $this->producao(data: '2026-02-02', quantidade: 25, ct: '0.5');
        $this->producao(data: '2026-01-31', quantidade: 999);
        $this->get(route('premiacao.index', ['colaborador_id' => $this->pessoa->id, 'mes' => 2, 'ano' => 2026]))
            ->assertOk()->assertSee('75 peças')->assertSee('1,5 dias')
            ->assertSee('Pendente de conferência')
            ->assertViewHas('producaoRegistrada', 75)
            ->assertViewHas('mediaProducaoDiaria', 50)
            ->assertSee('50,00 peças/dia')
            ->assertViewHas('calculo', fn ($calculo) => $calculo['pontos_metas'] === null && $calculo['atingimento'] === null);
        $this->post(route('premiacao.store'), $this->dados())->assertSessionHasErrors('producao');
        $this->assertDatabaseCount('pontuacoes', 0);
    }

    public function test_tela_soma_tipos_sem_meta_e_dias_pendentes_sem_mudar_calculo_historico(): void
    {
        $this->producao(quantidade: 30);
        $this->producao(data: '2026-02-02', quantidade: 40, tipo: 'tampo');
        $this->producao(data: '2026-02-03', quantidade: 10, ct: null);
        $this->get(route('premiacao.index', ['colaborador_id' => $this->pessoa->id, 'mes' => 2, 'ano' => 2026]))
            ->assertOk()->assertSee('80 peças')->assertSee('2,0 dias')
            ->assertViewHas('producaoRegistrada', 80)
            ->assertViewHas('mediaProducaoDiaria', null)
            ->assertSee('Dias a conferir')
            ->assertViewHas('calculo', fn ($calculo) => $calculo['quantidade'] === 30 && $calculo['pontos_metas'] === null);
    }

    public function test_apuracao_integrada_em_metas_preserva_contexto_e_permissoes(): void
    {
        $this->producao();
        $filtros = ['colaborador_id' => $this->pessoa->id, 'mes' => 2, 'ano' => 2026];
        $this->get(route('metas.index', $filtros))->assertOk()
            ->assertViewIs('desempenho.metas')
            ->assertSee('Definir metas')
            ->assertViewHas('setor', fn ($setor) => $setor->id === $this->pessoa->setor_id);
        $this->get(route('metas.index', [...$filtros, 'aba' => 'apuracao']))->assertOk()
            ->assertViewIs('desempenho.premiacao')
            ->assertViewHas('calculo', fn ($calculo) => $calculo['pontos_metas'] === 30)
            ->assertSee('Salvar rascunho');
        $this->get(route('premiacao.index', $filtros))->assertOk();

        $lider = User::create(['name' => 'Líder', 'email' => 'lider-metas@example.com', 'password' => 'password', 'perfil' => 'lider', 'ativo' => true]);
        $this->actingAs($lider)->get(route('metas.index', [...$filtros, 'aba' => 'apuracao']))
            ->assertForbidden();
        $this->post(route('premiacao.store'), $this->dados())->assertForbidden();
        $lider->update(['ativo' => false]);
        $this->get(route('metas.index', ['aba' => 'apuracao']))->assertForbidden();
    }

    private function dados(array $extra = []): array
    {
        $r = Pontuacao::first();

        return array_replace(['colaborador_id' => $this->pessoa->id, 'mes' => 2, 'ano' => 2026, 'zelo' => 20, 'assiduidade' => 40, 'relacionamento' => 10,
            'observacoes' => 'Conferido com a chefia; todos os dias e eventos contratuais revisados.', 'justificativa' => 'Conferência mensal pelo gerente.',
            'conferencia' => 1, 'acao' => 'salvar',
            'versao' => $r ? app(DesempenhoService::class)->versao($r, 'avaliacao') : ''], $extra);
    }

    public function test_cutoff_turns_and_product_changes_use_effective_history(): void
    {
        $s = app(PremiacaoService::class);
        [$i,$f] = $s->periodo(1, 2026);
        $this->assertSame('2026-01-01', $i->toDateString());
        $this->assertSame('2026-01-31', $f->toDateString());
        $this->producao('2026-01-25', 900);
        $this->producao('2026-01-26', 48, '0.5');
        MetaSetor::create(['setor_id' => $this->pessoa->setor_id, 'usuario_id' => $this->gerente->id, 'tipo_produto' => 'tampo', 'meta_diaria' => '60.00', 'inicio' => '2026-02-01', 'justificativa' => 'Mudança rara de produto.']);
        $this->producao('2026-02-25', 57, '1.0', 'tampo');
        $this->producao('2026-03-01', 900, '1.0', 'tampo');
        $c = $s->calcular($this->pessoa->id, 2, 2026);
        $this->assertSame(57, $c['quantidade']);
        $this->assertEquals(60, $c['meta']);
        $this->assertEquals(1, $c['dias_equivalentes']);
        $this->assertSame(30, $c['pontos_metas']);
    }

    public function test_thresholds_and_money_boundaries_do_not_round_into_next_band(): void
    {
        $s = app(PremiacaoService::class);
        $r = $this->producao();
        foreach ([69 => 0, 70 => 15, 90 => 15, 91 => 30, 100 => 30] as $q => $pontos) {
            $r->update(['quantidade' => $q]);
            $this->assertSame($pontos, $s->calcular($this->pessoa->id, 2, 2026)['pontos_metas']);
        }
        MetaSetor::first()->update(['meta_diaria' => '10000000.00']);
        $r->update(['quantidade' => 9000000]);
        $this->assertSame(15, $s->calcular($this->pessoa->id, 2, 2026)['pontos_metas']);
        foreach ([0 => 0, 4000 => 40000, 6000 => 60000, 8000 => 80000, 8500 => 85000, 9500 => 95000, 10000 => 100000] as $p => $v) {
            $this->assertSame($v, $s->valor($p));
        }
    }

    public function test_missing_turn_product_or_duplicate_day_blocks_assessment(): void
    {
        $r = $this->producao(ct: null);
        $this->post(route('premiacao.store'), $this->dados())->assertSessionHasErrors('producao');
        $r->update(['dias_equivalentes' => '1.0', 'tipo_produto' => 'tampo']);
        $this->post(route('premiacao.store'), $this->dados())->assertSessionHasErrors('producao');
        $r->update(['tipo_produto' => 'cuba']);
        $this->producao();
        $this->post(route('premiacao.store'), $this->dados())->assertSessionHasErrors('producao');
        $this->assertDatabaseCount('pontuacoes', 0);
    }

    public function test_a_worked_day_with_zero_pieces_still_counts_towards_target(): void
    {
        $this->post(route('producoes.store'), ['colaborador_id' => $this->pessoa->id, 'tipo_produto' => 'cuba', 'quantidade' => 0, 'data_producao' => '2026-02-01', 'dias_equivalentes' => '1.0'])->assertSessionHasNoErrors();
        $c = app(PremiacaoService::class)->calcular($this->pessoa->id, 2, 2026);
        $this->assertEquals(100, $c['meta']);
        $this->assertSame(0, $c['pontos_metas']);
        $this->post(route('premiacao.store'), $this->dados(['zelo' => 0, 'assiduidade' => 0, 'relacionamento' => 0, 'acao' => 'aprovar']))->assertSessionHasNoErrors();
        $this->assertSame(0, Pontuacao::first()->premio_dados['valor_centavos']);
    }

    public function test_approval_snapshot_audit_version_freeze_and_reopen(): void
    {
        $r = $this->producao();
        $url = route('premiacao.index', ['colaborador_id' => $this->pessoa->id, 'mes' => 2, 'ano' => 2026]);
        $this->get($url)->assertOk()->assertSee('Avaliar colaborador');
        $this->post(route('premiacao.store'), $this->dados())->assertSessionHasNoErrors();
        $old = $this->dados();
        $this->post(route('premiacao.store'), $this->dados(['acao' => 'aprovar']))->assertSessionHasNoErrors();
        $p = Pontuacao::firstOrFail();
        $this->assertSame('aprovado', $p->premio_dados['status']);
        $this->get($url)->assertOk()->assertSee('Pontuação registrada')->assertSee('Pontuação final')->assertSee('Reabrir avaliação')->assertDontSee('Avaliação do gerente')->assertDontSee('name="zelo" required', false);
        $this->assertSame(100000, $p->premio_dados['valor_centavos']);
        $this->assertSame($this->gerente->id, $p->premio_dados['aprovado_por']);
        $this->post(route('premiacao.store'), $old)->assertSessionHasErrors('versao');
        $prod = ['colaborador_id' => $this->pessoa->id, 'tipo_produto' => 'cuba', 'quantidade' => 10, 'data_producao' => '2026-02-01', 'dias_equivalentes' => '1.0'];
        $this->put(route('producoes.update', $r), [...$prod, 'justificativa' => 'Conferência das peças', 'versao' => app(\App\Services\DesempenhoService::class)->versao($r->fresh(), 'producao_correcao')])->assertSessionHasErrors('data_producao');
        $this->post(route('producoes.store'), $prod)->assertSessionHasErrors('data_producao');
        MetaSetor::first()->update(['meta_diaria' => 500]);
        $this->assertSame('100.00', $p->fresh()->premio_dados['evidencias'][0]['meta_diaria']);
        $this->get(route('avaliacoes.show', $p))->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('1.000,00');
        $this->get(route('ranking.index', ['mes' => 2, 'ano' => 2026]))->assertOk()->assertSee('Ranking mensal de produção');
        $this->post(route('premiacao.store'), $this->dados(['acao' => 'reabrir']))->assertSessionHasNoErrors();
        $this->put(route('producoes.update', $r), [...$prod, 'justificativa' => 'Conferência das peças', 'versao' => app(\App\Services\DesempenhoService::class)->versao($r->fresh(), 'producao_correcao')])->assertSessionHasNoErrors();
        $this->assertSame(3, \App\Models\DesempenhoHistorico::where('tipo', 'avaliacao')->count());
        $this->assertSame(1, \App\Models\DesempenhoHistorico::where('tipo', 'producao_correcao')->count());
        $this->assertSame('rascunho', $p->fresh()->premio_dados['status']);
    }

    public function test_premio_sem_elegibilidade_preserva_encerramento_do_periodo(): void
    {
        $this->producao();
        $this->post(route('premiacao.store'), $this->dados())->assertSessionHasNoErrors();
        $this->assertSame(100000, Pontuacao::first()->premio_dados['valor_centavos']);
        $this->assertArrayNotHasKey('elegibilidade', Pontuacao::first()->premio_dados);
        $this->assertArrayNotHasKey('exclusoes', Pontuacao::first()->premio_dados);
        $this->post(route('premiacao.store'), $this->dados(['acao' => 'aprovar', 'elegibilidade' => 'inelegivel', 'experiencia' => '1']))->assertSessionHasNoErrors();
        $this->assertSame(100000, Pontuacao::first()->premio_dados['valor_centavos']);
        $this->get(route('premiacao.index', ['colaborador_id' => $this->pessoa->id, 'mes' => 2, 'ano' => 2026]))->assertOk()->assertDontSee('Conferência de elegibilidade');
        $this->producao('2026-03-01');
        $this->post(route('premiacao.store'), $this->dados(['mes' => 3, 'versao' => '', 'acao' => 'aprovar']))->assertSessionHasErrors('acao');
    }

    public function test_approval_waits_for_midnight_in_sao_paulo_even_when_server_uses_utc(): void
    {
        $this->producao('2026-03-01');
        $this->travelTo(Carbon::parse('2026-04-01 00:30:00', 'UTC'));
        $this->post(route('premiacao.store'), $this->dados(['mes' => 3, 'acao' => 'aprovar']))->assertSessionHasErrors('acao');
        $this->travelTo(Carbon::parse('2026-04-01 03:00:00', 'UTC'));
        $this->post(route('premiacao.store'), $this->dados(['mes' => 3, 'acao' => 'aprovar']))->assertSessionHasNoErrors();
        $this->assertSame('2026-04-01T00:00:00-03:00', Pontuacao::first()->premio_dados['aprovado_em']);
    }

    public function test_observacao_opcional_e_justificativa_somente_em_correcoes_e_reabertura(): void
    {
        $this->producao();
        $dados = $this->dados(['observacoes' => null, 'justificativa' => null]);
        unset($dados['observacoes'], $dados['justificativa']);
        $this->post(route('premiacao.store'), $dados)->assertSessionHasNoErrors();
        $p = Pontuacao::firstOrFail();
        $this->assertNull($p->observacoes);
        $this->assertSame('Registro da avaliação mensal.', \App\Models\DesempenhoHistorico::latest('id')->first()->justificativa);
        $this->post(route('premiacao.store'), $this->dados(['zelo' => 10, 'observacoes' => null, 'justificativa' => null]))->assertSessionHasErrors('justificativa');
        $this->assertSame('100.00', $p->fresh()->pontuacao);
        $this->post(route('premiacao.store'), $this->dados(['observacoes' => null, 'justificativa' => null, 'acao' => 'aprovar']))->assertSessionHasNoErrors();
        $this->assertSame('aprovado', $p->fresh()->premio_dados['status']);
        $this->post(route('premiacao.store'), $this->dados(['observacoes' => null, 'justificativa' => null, 'acao' => 'reabrir']))->assertSessionHasErrors('justificativa');
        $this->post(route('premiacao.store'), $this->dados(['observacoes' => null, 'justificativa' => 'Revisar pontuação com a chefia.', 'acao' => 'reabrir']))->assertSessionHasNoErrors();
        $this->post(route('premiacao.store'), $this->dados(['observacoes' => 'Ok', 'justificativa' => 'Correção conferida com a chefia.']))->assertSessionHasNoErrors();
        $this->assertSame('Ok', $p->fresh()->observacoes);
    }

    public function test_notas_fixas_percentual_e_justificativa(): void
    {
        $this->producao(quantidade: 80);
        foreach (['zelo' => 15, 'assiduidade' => 20, 'relacionamento' => 7] as $campo => $valor) {
            $this->post(route('premiacao.store'), $this->dados([$campo => $valor]))->assertSessionHasErrors($campo);
        }
        $this->post(route('premiacao.store'), $this->dados(['justificativa' => '']))->assertSessionHasNoErrors();
        $this->post(route('premiacao.store'), $this->dados())->assertSessionHasNoErrors();
        $p = Pontuacao::firstOrFail();
        $this->assertSame('85.00', $p->premio_dados['percentual']);
        $this->assertSame(85000, $p->premio_dados['valor_centavos']);
        $this->assertSame('2026-02-01', $p->premio_dados['inicio']);
        $this->assertSame('2026-02-28', $p->premio_dados['fim']);
        [, $fim] = app(PremiacaoService::class)->periodo(2, 2028);
        $this->assertSame('2028-02-29', $fim->toDateString());
    }

    public function test_aprovacao_antiga_preserva_ciclo_e_valor_ao_reabrir(): void
    {
        $r = $this->producao('2026-01-27');
        $this->producao();
        $this->post(route('premiacao.store'), $this->dados(['acao' => 'aprovar']))->assertSessionHasNoErrors();
        $p = Pontuacao::firstOrFail();
        $snapshot = $p->premio_dados;
        $snapshot['regra'] = '2026-11-v1';
        $snapshot['inicio'] = '2026-01-26';
        $snapshot['fim'] = '2026-02-25';
        $snapshot['valor_centavos'] = 70000;
        unset($snapshot['percentual']);
        $p->update(['premio_dados' => $snapshot]);
        $this->get(route('premiacao.index', ['colaborador_id' => $this->pessoa->id, 'mes' => 2, 'ano' => 2026]))
            ->assertOk()->assertSee('700,00');
        $this->assertSame($snapshot, $p->fresh()->premio_dados);
        try {
            app(PremiacaoService::class)->conferirProducoes($r->toArray(), $r);
            $this->fail('Produção no ciclo aprovado anterior deveria estar bloqueada.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('data_producao', $e->errors());
        }
    }

    public function test_avaliacao_incompleta_pode_ser_apurada_e_acesso_continua_restrito(): void
    {
        $this->producao('2026-01-27');
        $avaliacao = Pontuacao::create(['colaborador_id' => $this->pessoa->id, 'usuario_id' => $this->gerente->id, 'mes' => 1, 'ano' => 2026, 'pontuacao' => 75]);
        $this->post(route('premiacao.store'), $this->dados(['mes' => 1,
            'versao' => app(DesempenhoService::class)->versao($avaliacao->fresh(), 'avaliacao')]))->assertSessionHasNoErrors();
        $this->assertSame('rascunho', $avaliacao->fresh()->premio_dados['status']);
        foreach ([['lider', true, 403], ['embalador', true, 403], ['gerente', false, 403]] as [$perfil,$ativo,$status]) {
            $this->gerente->update(['perfil' => $perfil, 'ativo' => $ativo]);
            $this->get(route('premiacao.index'))->assertStatus($status);
            $this->post(route('premiacao.store'), $this->dados())->assertForbidden();
        }
    }
}
