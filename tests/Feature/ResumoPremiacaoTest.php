<?php

namespace Tests\Feature;

use App\Models\Colaborador;
use App\Models\MetaSetor;
use App\Models\DesempenhoHistorico;
use App\Models\Pontuacao;
use App\Models\Producao;
use App\Models\Setor;
use App\Models\User;
use App\Services\DesempenhoService;
use App\Services\FechamentoPremiacaoService;
use App\Services\PremiacaoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResumoPremiacaoTest extends TestCase
{
    use RefreshDatabase { refreshDatabase as private refreshIsolatedDatabase; }

    private User $gerente;

    private Colaborador $pessoa;

    public function refreshDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Testes exigem SQLite em memória.');
        }
        $this->refreshIsolatedDatabase();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 10:00:00', 'America/Sao_Paulo'));
        $this->gerente = User::create(['name' => 'Gerente', 'email' => 'resumo@example.test', 'password' => 'password', 'perfil' => 'gerente', 'ativo' => true]);
        $this->actingAs($this->gerente);
        $this->pessoa = Colaborador::create(['nome' => 'Pessoa DEMO', 'sigla' => 'PD', 'setor_id' => Setor::create(['nome' => 'Acabamento'])->id, 'ativo' => true]);
        MetaSetor::create(['setor_id' => $this->pessoa->setor_id, 'usuario_id' => $this->gerente->id, 'inicio' => '2026-10-01', 'tipo_produto' => 'cuba', 'meta_diaria' => 100, 'justificativa' => 'Meta fictícia para os testes.']);
        Producao::create(['colaborador_id' => $this->pessoa->id, 'usuario_id' => $this->gerente->id, 'data_producao' => '2026-10-01', 'quantidade' => 80, 'tipo_produto' => 'cuba', 'dias_equivalentes' => '1.0']);
    }

    public function test_visao_do_mes_nao_inclui_colaboradores_da_embalagem_nas_pendencias(): void
    {
        Colaborador::create(['nome' => 'Pessoa da embalagem', 'sigla' => 'EMB',
            'setor_id' => Setor::create(['nome' => 'Embalagem'])->id, 'ativo' => true]);
        $resumo = app(FechamentoPremiacaoService::class)->resumo(10, 2026);
        $this->assertSame([$this->pessoa->id], $resumo['linhas']->pluck('colaborador.id')->values()->all());
        $this->assertSame(1, $resumo['pendentes']);
        $this->get(route('premiacao.resumo', ['mes' => 10, 'ano' => 2026]))
            ->assertOk()->assertDontSee('Pessoa da embalagem')->assertSee($this->pessoa->nome);
    }

    public function test_visao_mensal_exclui_lider_acabamento_e_mantem_lider_producao(): void
    {
        foreach (['Acabamento', 'Produção'] as $nomeSetor) {
            $usuario = User::create(['name' => 'Líder '.$nomeSetor, 'email' => uniqid().'@example.test', 'password' => 'password', 'perfil' => 'lider', 'ativo' => true]);
            $pessoa = Colaborador::create(['nome' => $usuario->name, 'sigla' => uniqid(), 'setor_id' => Setor::firstOrCreate(['nome' => $nomeSetor])->id, 'ativo' => true]);
            $pessoa->forceFill(['usuario_id' => $usuario->id])->save();
        }
        $resumo = app(FechamentoPremiacaoService::class)->resumo(10, 2026);
        $nomes = $resumo['linhas']->pluck('colaborador.nome');
        $this->assertFalse($nomes->contains('Líder Acabamento'));
        $this->assertTrue($nomes->contains('Líder Produção'));
        $this->assertTrue($nomes->contains($this->pessoa->nome));
        $this->assertSame(2, $resumo['pendentes']);
        $this->get(route('premiacao.resumo', ['mes' => 10, 'ano' => 2026]))
            ->assertOk()->assertDontSee('Líder Acabamento')->assertSee('Líder Produção');
    }

    private function rascunho(): Pontuacao
    {
        $this->post(route('premiacao.store'), ['colaborador_id' => $this->pessoa->id, 'mes' => 10, 'ano' => 2026, 'zelo' => 20, 'assiduidade' => 40, 'relacionamento' => 10, 'observacoes' => 'Conferência das evidências fictícias.', 'justificativa' => 'Avaliação mensal de demonstração.', 'conferencia' => 1, 'acao' => 'salvar'])->assertSessionHasNoErrors();

        return Pontuacao::firstOrFail();
    }

    public function test_meta_coletiva_soma_modelos_da_injetora_e_conta_dias_uteis_sem_lancamento(): void
    {
        $setor = Setor::create(['nome' => 'Produção']);
        $this->pessoa->update(['setor_id' => $setor->id]);
        $outraPessoa = Colaborador::create(['nome' => 'Outra pessoa', 'sigla' => 'OP', 'setor_id' => $setor->id, 'ativo' => true]);
        foreach (['cuba' => 200, 'tampo' => 100] as $tipo => $quantidade) {
            $produto = \App\Models\Produto::create(['codigo' => $tipo, 'nome' => $tipo, 'tipo_produto' => $tipo, 'ativo' => true]);
            \App\Models\ProducaoInjetora::create(['produto_id' => $produto->id, 'usuario_id' => $this->gerente->id, 'codigo_modelo' => $tipo, 'descricao_modelo' => $tipo, 'data_producao' => '2026-10-01', 'quantidade' => $quantidade]);
        }
        $servico = app(PremiacaoService::class);
        $resultado = $servico->calcular($this->pessoa->id, 10, 2026);
        $this->assertSame($resultado, $servico->calcular($outraPessoa->id, 10, 2026));
        $this->assertSame(300, $resultado['quantidade']);
        $this->assertSame(22, $resultado['dias_equivalentes']);
        $this->assertSame(6600, $resultado['meta']);
        $this->assertSame(0, $resultado['producao_injetora_por_dia']['2026-10-02']);
        $this->assertSame(0, $resultado['pontos_metas']);
        $this->get(route('premiacao.index', ['colaborador_id' => $this->pessoa->id, 'mes' => 10, 'ano' => 2026]))
            ->assertOk()->assertSee('Produção da injetora')->assertSee('300 peças')->assertSee('Dias trabalhados');
        $dados = ['setor_id' => $setor->id, 'tipo_produto' => 'injetora', 'meta_diaria' => 320, 'inicio' => '2026-10-16', 'justificativa' => 'Ajuste da capacidade diária do setor.'];
        $this->post(route('metas.setor.store'), $dados)->assertSessionHasNoErrors();
        $this->post(route('metas.setor.store'), $dados)->assertSessionHasErrors('inicio');
        $this->assertSame(6600, $servico->calcular($this->pessoa->id, 10, 2026)['meta']);
        $this->get(route('metas.index', ['aba' => 'metas', 'setor_id' => $setor->id, 'mes' => 12, 'ano' => 2026]))
            ->assertOk()->assertSee('320 peças por dia útil')->assertSee('300 peças por dia útil')->assertSee('01/12/2026');
    }

    private function fechamento(array $extra = []): array
    {
        return array_replace(['mes' => 10, 'ano' => 2026, 'versao' => app(FechamentoPremiacaoService::class)->resumo(10, 2026)['versao'], 'justificativa' => 'Conferência final dos dados mensais.', 'conferencia' => 1], $extra);
    }

    public function test_entrada_principal_abre_visao_mensal_e_preserva_periodo_na_navegacao(): void
    {
        $this->get(route('metas.index', ['mes' => 10, 'ano' => 2026]))
            ->assertOk()->assertViewIs('desempenho.resumo')
            ->assertSee('Visão do mês')->assertSee('Definir metas')
            ->assertSee('80 peças')->assertSee('80,00%')
            ->assertSee(route('metas.index', ['mes' => 10, 'ano' => 2026, 'aba' => 'metas']))
            ->assertSee(route('avaliacoes.index', ['mes' => 10, 'ano' => 2026]));
    }

    public function test_producao_sem_meta_permanece_visivel_e_cadastro_fica_fora_da_avaliacao(): void
    {
        MetaSetor::query()->delete();
        $filtros = ['mes' => 10, 'ano' => 2026, 'colaborador_id' => $this->pessoa->id];
        $this->get(route('premiacao.resumo', $filtros))->assertOk()
            ->assertSee('Sem meta')->assertSee('80 peças')
            ->assertViewHas('indicadores', fn ($dados) => $dados[$this->pessoa->id]['atingimento'] === null);
        $this->get(route('metas.index', [...$filtros, 'aba' => 'metas']))
            ->assertOk()->assertSee(route('metas.setor.store'))
            ->assertDontSee('action="'.route('premiacao.store').'"', false);
        $this->get(route('metas.index', [...$filtros, 'aba' => 'apuracao']))
            ->assertOk()->assertSee('action="'.route('premiacao.store').'"', false)
            ->assertDontSee(route('metas.setor.store'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('colaborador_produto_vigencias'));
        $this->assertDatabaseCount('pontuacoes', 0);
    }

    public function test_resumo_pendentes_totais_e_ficha_preservada(): void
    {
        $url = route('premiacao.resumo', ['mes' => 10, 'ano' => 2026]);
        $this->get($url)->assertOk()->assertSee('Aguardando avaliação')->assertViewHas('pendentes', 1);
        $p = $this->rascunho();
        $this->get($url)->assertOk()->assertSee('Rascunho')->assertSee('85,00%')->assertSee('850,00')->assertViewHas('totalCentavos', 85000);
        Producao::first()->update(['quantidade' => 1]);
        $this->get(route('premiacao.ficha', $p))->assertOk()->assertSee('850,00')->assertSee('80 peças')->assertSee('Imprimir / salvar em PDF');
        $this->assertSame('rascunho', $p->fresh()->premio_dados['status']);
    }

    public function test_fechamento_aprova_audita_bloqueia_producao_e_permite_reabrir(): void
    {
        $p = $this->rascunho();
        $this->post(route('premiacao.fechar'), $this->fechamento())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('aprovado', $p->fresh()->premio_dados['status']);
        $this->assertSame($this->gerente->id, $p->fresh()->premio_dados['aprovado_por']);
        $this->assertDatabaseCount('desempenho_historicos', 2);
        $this->post(route('premiacao.fechar'), $this->fechamento())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('desempenho_historicos', 2);
        $this->post(route('producoes.store'), ['colaborador_id' => $this->pessoa->id, 'data_producao' => '2026-10-02', 'tipo_produto' => 'cuba', 'quantidade' => 10, 'dias_equivalentes' => '1.0'])->assertSessionHasErrors('data_producao');
        $this->post(route('premiacao.store'), ['colaborador_id' => $this->pessoa->id, 'mes' => 10, 'ano' => 2026, 'zelo' => 20, 'assiduidade' => 40, 'relacionamento' => 10, 'observacoes' => 'Revisão com evidências suficientes.', 'justificativa' => 'Reabertura para corrigir a produção.', 'conferencia' => 1, 'acao' => 'reabrir', 'versao' => app(DesempenhoService::class)->versao($p->fresh(), 'avaliacao')])->assertSessionHasNoErrors();
        $this->assertSame('rascunho', $p->fresh()->premio_dados['status']);
        $this->assertDatabaseCount('desempenho_historicos', 3);
    }

    public function test_pendencias_versao_producao_e_mes_aberto_bloqueiam_fechamento(): void
    {
        $p = $this->rascunho();
        $dados = $this->fechamento();
        $p->update(['observacoes' => 'Alteração por outro gerente.']);
        $this->post(route('premiacao.fechar'), $dados)->assertSessionHasErrors('versao');
        $outra = Colaborador::create(['nome' => 'Pendente', 'sigla' => 'P2', 'ativo' => true, 'setor_id' => $this->pessoa->setor_id]);
        $this->post(route('premiacao.fechar'), $this->fechamento())->assertSessionHasErrors('fechamento');
        $outra->update(['ativo' => false]);
        Producao::first()->update(['quantidade' => 100]);
        $this->post(route('premiacao.fechar'), $this->fechamento())->assertSessionHasErrors('fechamento');
        $this->assertSame('rascunho', $p->fresh()->premio_dados['status']);
        $this->post(route('premiacao.fechar'), $this->fechamento(['mes' => 11]))->assertSessionHasErrors('fechamento');
    }

    public function test_permissoes_fechamento_e_ficha(): void
    {
        $p = $this->rascunho();
        $dados = $this->fechamento();
        $this->gerente->update(['perfil' => 'lider']);
        $this->get(route('premiacao.resumo'))->assertForbidden();
        $this->get(route('premiacao.ficha', $p))->assertForbidden();
        $this->post(route('premiacao.fechar'), $dados)->assertForbidden();
        $this->gerente->update(['perfil' => 'embalador']);
        $this->get(route('premiacao.resumo'))->assertForbidden();
        $this->get(route('premiacao.ficha', $p))->assertForbidden();
        $this->gerente->update(['perfil' => 'gerente', 'ativo' => false]);
        $this->post(route('premiacao.fechar'), $dados)->assertForbidden();
    }

    public function test_divergencia_no_segundo_rascunho_reverte_primeira_aprovacao(): void
    {
        $primeiro = $this->rascunho();
        $outra = Colaborador::create(['nome' => 'Z Segunda pessoa', 'sigla' => 'ZS', 'ativo' => true, 'setor_id' => $this->pessoa->setor_id]);
        $producao = Producao::create(['colaborador_id' => $outra->id, 'usuario_id' => $this->gerente->id, 'data_producao' => '2026-10-01', 'tipo_produto' => 'cuba', 'quantidade' => 100, 'dias_equivalentes' => '1.0']);
        $copia = $primeiro->replicate();
        $copia->colaborador_id = $outra->id;
        $calculo = app(PremiacaoService::class)->calcular($outra->id, 10, 2026);
        $copia->premio_dados = [...$copia->premio_dados, ...$calculo];
        $copia->save();
        $producao->update(['quantidade' => 10]);
        $this->post(route('premiacao.fechar'), $this->fechamento())->assertSessionHasErrors('fechamento');
        $this->assertSame('rascunho', $primeiro->fresh()->premio_dados['status']);
        $this->assertSame('rascunho', $copia->fresh()->premio_dados['status']);
        $this->assertDatabaseCount('desempenho_historicos', 1);
    }

    public function test_avaliacao_anterior_inativa_permanece_consultavel_e_nao_e_recalculada(): void
    {
        $p = Pontuacao::create(['colaborador_id' => $this->pessoa->id, 'usuario_id' => $this->gerente->id, 'mes' => 10, 'ano' => 2026, 'pontuacao' => 75]);
        $this->pessoa->update(['ativo' => false]);
        $this->get(route('premiacao.resumo', ['mes' => 10, 'ano' => 2026]))->assertOk()->assertSee('Avaliação anterior')->assertViewHas('pendentes', 1)->assertViewHas('totalCentavos', 0);
        $this->get(route('premiacao.ficha', $p))->assertOk()->assertSee('75,00')->assertSee('Não registrado');
        $this->post(route('premiacao.fechar'), $this->fechamento())->assertSessionHasErrors('fechamento');
        $this->assertNull($p->fresh()->premio_dados);
    }

    public function test_fechamento_atomico_em_falha_de_auditoria(): void
    {
        $p = $this->rascunho();
        DesempenhoHistorico::creating(function () {
            throw new \RuntimeException('Falha de auditoria simulada.');
        });
        try {
            app(FechamentoPremiacaoService::class)->fechar(10, 2026, $this->fechamento()['versao'], 'Conferência mensal pelo gerente.', $this->gerente);
            $this->fail('Era esperada falha na auditoria.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Falha de auditoria simulada.', $e->getMessage());
        } finally {
            DesempenhoHistorico::flushEventListeners();
        }
        $this->assertSame('rascunho', $p->fresh()->premio_dados['status']);
    }
}
