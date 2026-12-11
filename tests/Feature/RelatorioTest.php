<?php

namespace Tests\Feature;

use App\Models\Colaborador;
use App\Models\Perda;
use App\Models\Producao;
use App\Models\ProducaoInjetora;
use App\Models\Produto;
use App\Models\Setor;
use App\Models\User;
use App\Services\RelatorioPdfService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatorioTest extends TestCase
{
    use RefreshDatabase { refreshDatabase as private refreshIsolatedDatabase; }

    private User $gerente;

    private Colaborador $pessoa;

    private Produto $produto;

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
        $this->travelTo(Carbon::parse('2026-11-01 01:00:00', 'UTC'));
        $this->gerente = User::create(['name' => 'Gerente', 'email' => 'relatorios@example.test', 'password' => 'password', 'perfil' => 'gerente', 'ativo' => true]);
        $this->pessoa = Colaborador::create(['nome' => 'Pessoa teste', 'sigla' => 'PT', 'ativo' => true, 'setor_id' => Setor::create(['nome' => 'Acabamento'])->id]);
        $this->produto = Produto::create(['codigo' => 'C1', 'nome' => 'Cuba teste', 'tipo_produto' => 'cuba', 'valor_referencia' => '999.00', 'ativo' => false]);
        $this->actingAs($this->gerente);
    }

    private function producao(array $extra = []): Producao
    {
        return Producao::create([...['colaborador_id' => $this->pessoa->id, 'usuario_id' => $this->gerente->id, 'data_producao' => '2026-10-01', 'tipo_produto' => 'cuba', 'quantidade' => 2, 'dias_equivalentes' => '1.0'], ...$extra]);
    }

    public function test_pdf_real_abre_inline_com_nome_e_conteudo_valido(): void
    {
        $this->producao();
        $resposta = $this->get(route('relatorios.index', ['tipo' => 'producao', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'formato' => 'pdf']))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="nexoflow-producao-2026-10-01-a-2026-10-31.pdf"');
        $this->assertStringStartsWith('%PDF-', $resposta->getContent());
        $this->assertStringContainsString('%%EOF', $resposta->getContent());
    }

    public function test_pdf_respeita_filtros_e_exporta_todas_as_paginas_sem_links_de_tela(): void
    {
        for ($i = 0; $i < 31; $i++) $this->producao();
        $this->producao(['data_producao' => '2026-09-30']);
        $this->mock(RelatorioPdfService::class, function ($mock) {
            $mock->shouldReceive('abrir')->once()->withArgs(function ($html, $nome) {
                $this->assertSame(1, substr_count($html, 'Pessoa teste'));
                $this->assertSame(1, substr_count($html, '01/10/2026</td>'));
                $this->assertStringContainsString('rowspan="31"', $html);
                $this->assertStringNotContainsString('30/09/2026', $html);
                $this->assertStringNotContainsString('window.print()', $html);
                $this->assertStringNotContainsString('Ver lançamentos', $html);
                return true;
            })->andReturn(response('%PDF-1.7', 200, ['Content-Type' => 'application/pdf']));
        });
        $this->get(route('relatorios.index', ['tipo' => 'producao', 'visao' => 'detalhado', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'page' => 2, 'formato' => 'pdf']))->assertOk();
    }

    public function test_comparativo_csv_preserva_filtro_e_totais(): void
    {
        $this->pessoa->setor->update(['nome' => 'Acabamento']);
        $this->producao(['quantidade' => 7]);
        $this->producao(['data_producao' => '2026-10-02', 'quantidade' => 999]);
        $csv = $this->get(route('relatorios.index', ['tipo' => 'comparativo', 'data' => '2026-10-01', 'formato' => 'csv']))
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringContainsString('01/10/2026', $csv);
        $this->assertStringNotContainsString('02/10/2026', $csv);
        $this->assertStringContainsString('TOTAL;0;7;0;', $csv);
    }

    public function test_resumo_padrao_agrupa_colaborador_e_respeita_filtros_e_exportacoes(): void
    {
        $this->producao(['quantidade' => 12]);
        $this->producao(['tipo_produto' => 'tampo', 'quantidade' => 8]);
        $this->producao(['data_producao' => '2026-09-30', 'quantidade' => 999]);
        $filtros = ['tipo' => 'producao', 'inicio' => '2026-10-01', 'fim' => '2026-10-31'];
        $resposta = $this->get(route('relatorios.index', $filtros))->assertOk()->assertSee('Resumo por colaborador no período')->assertDontSee('Setor atual')->assertSee('Exportar CSV');
        $this->assertSame([[$this->pessoa->nome, 12, 8, 20]], $resposta->viewData('linhas')->values()->all());
        $this->assertSame(20, (int) $resposta->viewData('totais')->quantidade);
        $this->get(route('relatorios.index', [...$filtros, 'tipo_produto' => 'cuba']))->assertOk()
            ->assertViewHas('linhas', fn ($linhas) => $linhas->first() === [$this->pessoa->nome, 12, 0, 12]);
        $this->get(route('relatorios.index', [...$filtros, 'formato' => 'imprimir']))->assertOk()
            ->assertSee('Total de peças')->assertSee('Média (peças/dia)')->assertDontSee('Ver lançamentos');
        $csv = $this->get(route('relatorios.index', [...$filtros, 'formato' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('20;2,0;10,00', $csv);
        $this->assertSame(1, substr_count($csv, $this->pessoa->nome));
        $this->get(route('relatorios.index', [...$filtros, 'visao' => 'detalhado', 'colaborador_id' => $this->pessoa->id]))
            ->assertOk()->assertViewHas('linhas', fn ($linhas) => $linhas->count() === 2);
    }

    public function test_matriz_acabamento_soma_por_data_tipo_e_pessoa_e_exclui_outros_setores(): void
    {
        $outra = Colaborador::create(['nome' => 'Outra pessoa', 'sigla' => 'O2', 'ativo' => true, 'setor_id' => $this->pessoa->setor_id]);
        $fora = Colaborador::create(['nome' => 'Fora do acabamento', 'sigla' => 'FORA', 'ativo' => true, 'setor_id' => Setor::create(['nome' => 'Embalagem'])->id]);
        $this->producao(['quantidade' => 3]);
        $this->producao(['quantidade' => 4]);
        $this->producao(['quantidade' => 2, 'tipo_produto' => 'tampo']);
        $this->producao(['quantidade' => 0, 'colaborador_id' => $outra->id, 'data_producao' => '2026-10-02']);
        $this->producao(['quantidade' => 999, 'colaborador_id' => $fora->id]);
        $f = ['tipo' => 'producao', 'inicio' => '2026-10-01', 'fim' => '2026-10-31'];
        $r = $this->get(route('relatorios.index', $f))->assertOk()->assertDontSee('Fora do acabamento')->assertDontSee('Setor atual');
        $m = $r->viewData('matrizAcabamento');
        $r->assertSee('Total do período')->assertDontSee('acabamento-dia')->assertDontSee('01/10/2026');
        $this->assertSame(2, $m['pessoas']->count());
        $this->assertSame(7, $m['dias']['2026-10-01']->get($this->pessoa->id.'-cuba'));
        $this->assertSame(0, $m['dias']['2026-10-02']->get($outra->id.'-cuba'));
        $this->assertNull($m['dias']['2026-10-01']->get($outra->id.'-cuba'));
        $this->assertSame(9, (int) $r->viewData('totais')->quantidade);
        $detalhado = $this->get(route('relatorios.index', [...$f, 'visao' => 'detalhado']))->assertOk();
        $matrizDetalhada = $detalhado->viewData('matrizAcabamento');
        $this->assertSame([3, 4, 2], $matrizDetalhada['dias']['2026-10-01'][$this->pessoa->id]->pluck('quantidade')->all());
        $detalhado->assertSee('Dias')->assertDontSee('C/T')->assertDontSee('Setor atual');
        $this->assertSame(1, substr_count($detalhado->getContent(), '01/10/2026</td>'));
        $this->assertStringContainsString('rowspan="3"', $detalhado->getContent());
        $csv = $this->get(route('relatorios.index', [...$f, 'formato' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('9;3,0;3,00', $csv);
        $this->assertStringNotContainsString('01/10/2026', $csv);
        $this->assertStringNotContainsString('999', $csv);
        $this->get(route('relatorios.index', [...$f, 'colaborador_id' => $outra->id]))->assertOk()
            ->assertViewHas('matrizAcabamento', fn ($matriz) => $matriz['pessoas']->count() === 1);
    }

    public function test_detalhado_mostra_dias_e_total_de_pecas_por_colaborador(): void
    {
        $this->producao(['quantidade' => 12, 'dias_equivalentes' => '0.5']);
        $this->producao(['quantidade' => 8, 'dias_equivalentes' => '0.5', 'tipo_produto' => 'tampo']);
        $this->producao(['quantidade' => 10, 'dias_equivalentes' => '1.0', 'data_producao' => '2026-10-02']);
        $f = ['tipo' => 'producao', 'visao' => 'detalhado', 'inicio' => '2026-10-01', 'fim' => '2026-10-31'];
        foreach (['tela', 'imprimir'] as $formato) {
            $r = $this->get(route('relatorios.index', [...$f, 'formato' => $formato]))->assertOk();
            $r->assertSee('class="total-dias">2,0</td>', false)->assertSee('class="total-pecas">30</td>', false)
                ->assertSee('class="media-colaborador">15,00</td>', false)
                ->assertDontSee('C/T')->assertDontSee('C: Cuba');
            $this->assertSame(1, substr_count($r->getContent(), '01/10/2026</td>'));
            $this->assertSame(2, substr_count($r->getContent(), 'class="dias-trabalhados">0,5</td>'));
        }
        $this->get(route('relatorios.index', [...$f, 'fim' => '2026-10-01']))->assertOk()
            ->assertSee('class="media-colaborador">20,00</td>', false);
        $diario = $this->get(route('relatorios.index', [...$f, 'visao' => 'resumo']))->assertOk();
        $diario->assertSee('Média (peças/dia)')->assertSee('class="media-periodo">15,00</td>', false);
        $this->assertSame(2.0, $diario->viewData('matrizAcabamento')['indicadores'][$this->pessoa->id]['dias']);
        $this->producao(['quantidade' => 5, 'dias_equivalentes' => null, 'data_producao' => '2026-10-03']);
        $this->get(route('relatorios.index', $f))->assertOk()
            ->assertSee('class="media-colaborador">—</td>', false);
        $this->get(route('relatorios.index', [...$f, 'visao' => 'resumo']))->assertOk()
            ->assertSee('class="media-periodo">—</td>', false);
    }

    private function perda(array $extra = []): Perda
    {
        return Perda::create([...['produto_id' => $this->produto->id, 'setor_id' => $this->pessoa->setor_id, 'usuario_id' => $this->gerente->id, 'data_perda' => '2026-10-31', 'quantidade' => 2, 'valor_unitario_registrado' => '0.29', 'valor_total' => '0.58', 'motivo' => 'Peça trincada'], ...$extra]);
    }

    public function test_comparativo_acumula_acabamento_e_avarias_de_outros_setores(): void
    {
        $this->pessoa->setor->update(['nome' => 'Produção']);
        $acabamento = Colaborador::create(['nome' => 'Acabador', 'sigla' => 'AC', 'ativo' => true, 'setor_id' => Setor::create(['nome' => 'Acabamento'])->id]);
        $this->producao(['quantidade' => 99]);
        $this->producao(['colaborador_id' => $acabamento->id, 'quantidade' => 6]);
        $this->producao(['colaborador_id' => $acabamento->id, 'tipo_produto' => 'tampo', 'quantidade' => 5, 'data_producao' => '2026-10-02']);
        $this->perda(['data_perda' => '2026-10-01']);
        ProducaoInjetora::create(['produto_id' => $this->produto->id, 'usuario_id' => $this->gerente->id, 'codigo_modelo' => 'C1', 'descricao_modelo' => 'Cuba teste', 'data_producao' => '2026-10-01', 'quantidade' => 10]);

        $filtros = ['tipo' => 'comparativo', 'mes' => 10, 'ano' => 2026];
        $this->get(route('relatorios.index', $filtros))->assertOk()
            ->assertViewHas('linhas', [
                ['01/10/2026', 10, 6, 2, 2],
                ['02/10/2026', '—', 5, 0, 'A conferir'],
            ]);
        $this->get(route('relatorios.index', [...$filtros, 'formato' => 'imprimir']))
            ->assertOk()->assertSee('Diferença acumulada: 2')->assertSee('Dias a conferir: 1');
    }

    public function test_totais_csv_impressao_incluem_todas_as_paginas(): void
    {
        for ($i = 0; $i < 23; $i++) {
            $this->producao();
        }
        $this->producao(['data_producao' => '2026-09-30', 'quantidade' => 999]);
        $filtros = ['tipo' => 'producao', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'visao' => 'detalhado'];
        $tela = $this->get(route('relatorios.index', [...$filtros, 'page' => 2]))->assertOk();
        $this->assertSame(46, (int) $tela->viewData('totais')->quantidade);
        $this->assertCount(8, $tela->viewData('linhas'));
        $csv = $this->get(route('relatorios.index', [...$filtros, 'page' => 2, 'formato' => 'csv']))->assertOk();
        $conteudo = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $conteudo);
        $this->assertSame(23, substr_count($conteudo, 'Pessoa teste'));
        $this->assertStringContainsString('TOTAL (23 registros)', $conteudo);
        $this->assertStringNotContainsString('999', $conteudo);
        $impressao = $this->get(route('relatorios.index', [...$filtros, 'page' => 2, 'formato' => 'imprimir']))->assertOk()->assertSee('Imprimir / salvar em PDF');
        $this->assertCount(23, $impressao->viewData('linhas'));
    }

    public function test_filtros_de_producao_combinados_e_limites(): void
    {
        $this->producao();
        $this->producao(['data_producao' => '2026-10-31']);
        $this->producao(['tipo_produto' => 'tampo']);
        $outra = Colaborador::create(['nome' => 'Outra', 'sigla' => 'O2', 'ativo' => true, 'setor_id' => Setor::create(['nome' => 'Corte'])->id]);
        $this->producao(['colaborador_id' => $outra->id]);
        $filtros = ['tipo' => 'producao', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'colaborador_id' => $this->pessoa->id, 'setor_id' => $this->pessoa->setor_id, 'tipo_produto' => 'cuba'];
        $this->assertSame(2, (int) $this->get(route('relatorios.index', $filtros))->assertOk()->viewData('totais')->registros);
        $this->assertSame(1, (int) $this->get(route('relatorios.index', [...$filtros, 'tipo_produto' => 'tampo']))->assertOk()->viewData('totais')->registros);
        $this->assertSame(2, (int) $this->get(route('relatorios.index', [...$filtros, 'setor_id' => $outra->setor_id]))->assertOk()->viewData('totais')->registros);
    }

    public function test_perdas_preservam_preco_historico_e_filtros(): void
    {
        $this->perda();
        $this->perda(['data_perda' => '2026-11-01']);
        $this->perda(['setor_id' => Setor::create(['nome' => 'Outro setor'])->id]);
        $filtros = ['tipo' => 'perdas', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'produto_id' => $this->produto->id, 'setor_id' => $this->pessoa->setor_id];
        $tela = $this->get(route('relatorios.index', $filtros))->assertOk()->assertSee('(inativo)')->assertSee('0,58');
        $this->assertSame(1, (int) $tela->viewData('totais')->registros);
        $this->assertEquals(0.58, $tela->viewData('totais')->prejuizo);
        $csv = $this->get(route('relatorios.index', [...$filtros, 'formato' => 'csv']))->streamedContent();
        $this->assertStringContainsString('0,29', $csv);
        $this->assertStringNotContainsString('999,00', $csv);
        $this->get(route('relatorios.index', [...$filtros, 'formato' => 'imprimir']))->assertOk()->assertSee('Cuba teste')->assertSee('Setor: Acabamento');
    }

    public function test_csv_neutraliza_formulas_e_html_e_escapado(): void
    {
        $this->produto->update(['codigo' => '=2+2']);
        $this->perda(['motivo' => " \t=HYPERLINK(\"evil\")"]);
        $csv = $this->get(route('relatorios.index', ['tipo' => 'perdas', 'formato' => 'csv']))->streamedContent();
        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringContainsString("' \t=HYPERLINK", $csv);
        $this->pessoa->update(['nome' => '<script>alert(1)</script>']);
        $this->producao();
        $this->get(route('relatorios.index', ['formato' => 'imprimir']))->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_embalador_nao_acessa_relatorios(): void
    {
        $this->producao(['quantidade' => 777]);
        $embalador = User::create(['name' => 'Embalador', 'email' => 'emb@example.test', 'password' => 'password', 'perfil' => 'embalador', 'ativo' => true]);
        $this->producao(['usuario_id' => $embalador->id, 'quantidade' => 5]);
        $this->actingAs($embalador);
        foreach (['producao', 'perdas', 'injetora', 'premiacao', 'comparativo'] as $tipo) {
            foreach (['tela', 'csv', 'imprimir', 'pdf'] as $formato) {
                $this->get(route('relatorios.index', compact('tipo', 'formato')))->assertForbidden();
            }
        }
        $this->get(route('producoes.index'))->assertOk();
        $embalador->update(['ativo' => false]);
        $this->get(route('relatorios.index'))->assertForbidden();
        auth()->logout();
        $this->get(route('relatorios.index'))->assertRedirect(route('login'));
    }

    public function test_resumos_perdas_limitam_cinco_e_respeitam_filtros(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $produto = Produto::create(['codigo' => 'R'.$i, 'tipo_produto' => 'cuba', 'ativo' => true]);
            $this->perda(['produto_id' => $produto->id, 'motivo' => 'Motivo '.$i, 'quantidade' => $i]);
        }
        $this->perda(['motivo' => 'Mais frequente', 'quantidade' => 1]);
        $this->perda(['motivo' => 'Mais frequente', 'quantidade' => 1]);
        $this->perda(['data_perda' => '2026-09-01', 'motivo' => 'Fora do período', 'quantidade' => 999]);
        $filtros = ['tipo' => 'perdas', 'inicio' => '2026-10-01', 'fim' => '2026-10-31'];
        $resposta = $this->get(route('relatorios.index', $filtros))->assertOk();
        $this->assertCount(5, $resposta->viewData('motivosFrequentes'));
        $this->assertSame('Mais frequente', $resposta->viewData('motivosFrequentes')->first()->motivo);
        $this->assertCount(5, $resposta->viewData('referenciasComPerdas'));
        $this->assertSame('R6', $resposta->viewData('referenciasComPerdas')->first()->produto->codigo);
        $this->get(route('relatorios.index', [...$filtros, 'produto_id' => $this->produto->id]))
            ->assertOk()->assertViewHas('referenciasComPerdas', fn ($linhas) => $linhas->count() === 1)
            ->assertViewHas('motivosFrequentes', fn ($linhas) => $linhas->count() === 1);
        $this->get(route('relatorios.index', [...$filtros, 'formato' => 'imprimir']))
            ->assertOk()->assertSee('Motivos mais frequentes')->assertSee('Referências com mais perdas')->assertDontSee('Fora do período');
    }

    public function test_validacao_periodo_padrao_e_consulta_vazia(): void
    {
        $this->get(route('relatorios.index'))->assertOk()->assertSee('Nenhum registro')->assertViewHas('filtros', fn ($f) => $f['inicio'] === '2026-10-01' && $f['fim'] === '2026-10-31');
        foreach ([['inicio' => '2026-10-31', 'fim' => '2026-10-01'], ['inicio' => 'inválido'], ['tipo' => 'desconhecido'], ['formato' => 'exe'], ['produto_id' => 99999, 'tipo' => 'perdas'], ['colaborador_id' => 99999], ['setor_id' => 99999, 'tipo' => 'perdas']] as $filtro) {
            $this->get(route('relatorios.index', $filtro))->assertSessionHasErrors();
        }
        $this->gerente->update(['perfil' => 'lider']);
        $this->get(route('relatorios.index', ['tipo' => 'perdas']))->assertForbidden();
        $this->assertDatabaseCount('producoes', 0);
        $this->assertDatabaseCount('perdas', 0);
    }
}
