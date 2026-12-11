<?php

namespace Tests\Feature;

use App\Models\Colaborador;
use App\Models\Pontuacao;
use App\Models\ProducaoInjetora;
use App\Models\Produto;
use App\Models\Setor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatoriosComplementaresTest extends TestCase
{
    use RefreshDatabase { refreshDatabase as private refreshIsolatedDatabase; }

    private User $gerente;

    private Produto $produto;

    private Setor $setor;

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
        $this->gerente = User::create(['name' => 'Gerente', 'email' => 'complementares@example.test', 'password' => 'password', 'perfil' => 'gerente', 'ativo' => true]);
        $this->produto = Produto::create(['codigo' => 'COD-ATUAL', 'nome' => 'Nome atual', 'tipo_produto' => 'cuba', 'valor_referencia' => 100, 'ativo' => false]);
        $this->setor = Setor::create(['nome' => 'Produção']);
        $this->actingAs($this->gerente);
    }

    private function injetora(string $dia, array $extra = []): ProducaoInjetora
    {
        return ProducaoInjetora::create([...['produto_id' => $this->produto->id, 'usuario_id' => $this->gerente->id, 'data_producao' => $dia, 'codigo_modelo' => 'COD-ANTIGO', 'descricao_modelo' => 'Descrição histórica', 'quantidade' => 10], ...$extra]);
    }

    public function test_dias_trabalhados_contam_datas_distintas_e_volta_preserva_periodo(): void
    {
        $outro = Produto::create(['codigo' => 'OUTRO', 'tipo_produto' => 'cuba', 'ativo' => true]);
        $this->injetora('2026-10-01', ['quantidade' => 0]);
        $this->injetora('2026-10-02');
        $this->injetora('2026-10-01', ['produto_id' => $outro->id, 'codigo_modelo' => 'OUTRO']);
        $this->injetora('2026-09-30');
        $filtros = ['tipo' => 'injetora', 'inicio' => '2026-10-01', 'fim' => '2026-10-31'];
        $this->get(route('relatorios.index', $filtros))->assertOk()
            ->assertViewHas('resumo', fn ($resumo) => $resumo['Dias trabalhados'] === 2)
            ->assertSee('Dias trabalhados:')->assertDontSee('Ver produção total');
        $voltar = route('relatorios.index', [...$filtros, 'formato' => 'tela']);
        $this->get(route('relatorios.index', [...$filtros, 'detalhes' => 1, 'produto_id' => $outro->id]))->assertOk()
            ->assertViewHas('resumo', fn ($resumo) => $resumo['Dias trabalhados'] === 1)
            ->assertSee('Ver produção total')->assertSee($voltar);
        $this->get(route('relatorios.index', [...$filtros, 'formato' => 'imprimir']))->assertOk()->assertSee('Dias trabalhados: 2');
        $this->get(route('relatorios.index', [...$filtros, 'inicio' => '2026-08-01', 'fim' => '2026-08-31']))->assertOk()
            ->assertViewHas('resumo', fn ($resumo) => $resumo['Dias trabalhados'] === 0);
    }

    public function test_referencias_nas_linhas_e_datas_em_blocos_de_sete(): void
    {
        for ($dia = 1; $dia <= 15; $dia++) $this->injetora(sprintf('2026-10-%02d', $dia));
        $resposta = $this->get(route('relatorios.index', ['tipo' => 'injetora', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'detalhes' => 1]))
            ->assertOk()->assertSee('Parte 1 de 3')->assertSee('Parte 2 de 3')->assertSee('Parte 3 de 3');
        preg_match_all('/<thead\b.*?<\/thead>/s', $resposta->getContent(), $cabecalhos);
        $this->assertSame([9, 9, 3], array_map(fn ($html) => substr_count($html, '<th '), $cabecalhos[0]));
    }

    public function test_pdf_real_da_injetora_premiacao_e_comparativo(): void
    {
        $this->injetora('2026-10-01');
        $this->avaliacao();
        foreach ([
            ['tipo' => 'injetora'],
            ['tipo' => 'injetora', 'detalhes' => 1],
            ['tipo' => 'injetora', 'produto_id' => $this->produto->id],
            ['tipo' => 'premiacao', 'mes' => 10, 'ano' => 2026],
            ['tipo' => 'comparativo', 'mes' => 10, 'ano' => 2026],
            ['tipo' => 'perdas'],
        ] as $filtro) {
            $resposta = $this->get(route('relatorios.index', [...$filtro, 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'formato' => 'pdf']))
                ->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $resposta->getContent());
        }
    }

    public function test_matriz_ordena_referencias_preserva_zero_e_soma_totais(): void
    {
        $outro = Produto::create(['codigo' => '2', 'nome' => 'Outra peça', 'tipo_produto' => 'cuba', 'ativo' => true]);
        $this->injetora('2026-10-01', ['codigo_modelo' => '10', 'quantidade' => 7]);
        $this->injetora('2026-10-02', ['codigo_modelo' => '10', 'quantidade' => 0]);
        $this->injetora('2026-10-01', ['produto_id' => $outro->id, 'codigo_modelo' => '2', 'quantidade' => 3]);
        $filtros = ['tipo' => 'injetora', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'detalhes' => 1];
        $resposta = $this->get(route('relatorios.index', $filtros))->assertOk()->assertSeeInOrder(['>2</th>', '>10</th>'], false)->assertSee('—');
        $matriz = $resposta->viewData('matrizInjetora');
        $this->assertSame(['2', '10'], $matriz['referencias']->all());
        $this->assertEquals(0, $matriz['dias']['2026-10-02']->get('10'));
        $this->assertFalse($matriz['dias']['2026-10-02']->has('2'));
        $this->assertSame(10, $matriz['totaisReferencias']->sum());
        $this->get(route('relatorios.index', [...$filtros, 'formato' => 'imprimir']))
            ->assertOk()->assertSee('Produção por referência e data')->assertSee('Total por dia')->assertSee('01/10')->assertDontSee('Descrição histórica');
    }

    private function avaliacao(array $extra = []): Pontuacao
    {
        $pessoa = Colaborador::create(['nome' => 'Pessoa '.uniqid(), 'sigla' => uniqid(), 'setor_id' => $this->setor->id, 'ativo' => true]);

        return Pontuacao::create([...['colaborador_id' => $pessoa->id, 'usuario_id' => $this->gerente->id, 'mes' => 10, 'ano' => 2026, 'pontuacao' => 85, 'observacoes' => 'Parecer registrado.',
            'premio_dados' => ['status' => 'aprovado', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'percentual' => '85.00', 'valor_centavos' => 85000, 'aprovado_por' => $this->gerente->id, 'aprovado_em' => '2026-11-01T10:00:00-03:00']], ...$extra]);
    }

    public function test_injetora_totais_historicos_csv_e_impressao_entre_paginas(): void
    {
        for ($i = 1; $i <= 23; $i++) {
            $this->injetora(sprintf('2026-10-%02d', $i));
        }
        $this->injetora('2026-09-30', ['quantidade' => 999]);
        $outroModelo = Produto::create(['codigo' => 'TAMPO', 'tipo_produto' => 'tampo', 'ativo' => true]);
        $this->injetora('2026-10-01', ['produto_id' => $outroModelo->id, 'codigo_modelo' => 'TAMPO', 'quantidade' => 15]);
        $filtros = ['tipo' => 'injetora', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'produto_id' => $this->produto->id];
        $periodo = collect($filtros)->except('produto_id')->all();
        $this->get(route('relatorios.index', $periodo))->assertOk()
            ->assertSee('245 peças')->assertSee('Produção total por dia')->assertDontSee('COD-ANTIGO')
            ->assertViewHas('totaisDiarios', fn ($dias) => $dias->count() === 23 && (int) $dias->first()->total === 25);
        $this->get(route('relatorios.index', [...$periodo, 'detalhes' => 1]))->assertOk()->assertSee('COD-ANTIGO');
        $this->get(route('relatorios.index', [...$periodo, 'formato' => 'imprimir']))->assertOk()
            ->assertSee('245 peças')->assertDontSee('COD-ANTIGO')
            ->assertViewHas('linhas', fn ($linhas) => $linhas->count() === 23 && $linhas->first() === ['01/10/2026', '25']);
        $r = $this->get(route('relatorios.index', [...$filtros, 'page' => 2]))->assertOk()->assertDontSee('Descrição histórica')->assertSee('COD-ANTIGO')->assertViewHas('cabecalhos', ['Data', 'Referência', 'Quantidade', 'Responsável']);
        $this->assertCount(3, $r->viewData('linhas'));
        $this->assertSame(230, $r->viewData('resumo')['Peças produzidas']);
        $csv = $this->get(route('relatorios.index', [...$filtros, 'formato' => 'csv', 'page' => 2]))->assertOk()->streamedContent();
        $this->assertSame(23, substr_count($csv, 'COD-ANTIGO'));
        $this->assertStringNotContainsString('COD-ATUAL', $csv);
        $this->assertStringNotContainsString('999', $csv);
        $this->assertStringContainsString('TOTAL (23 registros)', $csv);
        $csvDiario = $this->get(route('relatorios.index', [...$periodo, 'formato' => 'csv', 'page' => 2]))->assertOk()->streamedContent();
        $this->assertStringContainsString('Data;"Peças produzidas"', $csvDiario);
        $this->assertStringContainsString('01/10/2026;25', $csvDiario);
        $this->assertStringContainsString('23/10/2026;10', $csvDiario);
        $this->assertStringContainsString('"TOTAL (23 dias trabalhados)";245', $csvDiario);
        $this->assertStringNotContainsString('COD-ANTIGO', $csvDiario);
        $this->assertStringNotContainsString('999', $csvDiario);
        $csvDetalhado = $this->get(route('relatorios.index', [...$periodo, 'formato' => 'csv', 'detalhes' => 1]))->assertOk()->streamedContent();
        $this->assertStringContainsString('COD-ANTIGO', $csvDetalhado);
        $this->assertStringContainsString('TAMPO', $csvDetalhado);
        $this->assertCount(23, $this->get(route('relatorios.index', [...$filtros, 'formato' => 'imprimir']))->assertOk()->viewData('linhas'));
        $this->assertDatabaseCount('producoes', 0);
    }

    public function test_premiacao_totais_status_filtros_e_valores_preservados(): void
    {
        $p = $this->avaliacao();
        $rascunho = $this->avaliacao(['premio_dados' => ['status' => 'rascunho', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'percentual' => '70.00', 'valor_centavos' => 70000]]);
        $this->avaliacao(['premio_dados' => ['status' => 'aprovado', 'inicio' => '2026-09-26', 'fim' => '2026-10-25', 'valor_centavos' => 40000]]);
        $this->avaliacao(['premio_dados' => null]);
        $this->avaliacao(['mes' => 9]);
        $f = ['tipo' => 'premiacao', 'mes' => 10, 'ano' => 2026];
        $r = $this->get(route('relatorios.index', $f))->assertOk()->assertSee('26/09/2026 a 25/10/2026')->assertSee('Não registrado');
        $this->assertSame(['Competência', 'Colaborador', 'Setor atual', 'Pontos / 100', 'Percentual registrado', 'Prêmio estimado (R$)', 'Situação', 'Período preservado'], $r->viewData('cabecalhos'));
        $r->assertDontSee('Avaliador')->assertDontSee('Aprovador')->assertDontSee('Justificativa / parecer')->assertDontSee('Parecer registrado.')->assertSee('tabela-premiacao');
        $csvLimpo = $this->get(route('relatorios.index', [...$f, 'formato' => 'csv']))->assertOk()->streamedContent();
        $linhasCsv = array_map(fn ($linha) => str_getcsv($linha, ';', '"', ''), explode("\n", trim($csvLimpo)));
        $this->assertCount(8, $linhasCsv[0]);
        $this->assertSame('1950,00', end($linhasCsv)[5]);
        $this->assertSame(4, $r->viewData('resumo')['Avaliações registradas']);
        $this->assertSame('1950,00', $r->viewData('resumo')['Total estimado (R$)']);
        $this->assertSame(1, $r->viewData('resumo')['Valores não registrados']);
        $this->assertSame(2, $this->get(route('relatorios.index', [...$f, 'status' => 'aprovado']))->assertOk()->viewData('resumo')['Aprovadas']);
        $this->assertCount(1, $this->get(route('relatorios.index', [...$f, 'status' => 'rascunho']))->assertOk()->viewData('linhas'));
        $r->assertDontSee('value="legado"', false)->assertDontSee('Avaliações anteriores');
        $this->get(route('relatorios.index', [...$f, 'status' => 'legado']))->assertSessionHasErrors('status');
        $this->assertCount(1, $this->get(route('relatorios.index', [...$f, 'colaborador_id' => $p->colaborador_id, 'setor_id' => $this->setor->id]))->assertOk()->viewData('linhas'));
        $this->get(route('relatorios.index', [...$f, 'formato' => 'imprimir']))->assertOk()->assertSee('1950,00')->assertSee('Mês de referência');
        $csv = $this->get(route('relatorios.index', [...$f, 'formato' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('85,00%', $csv);
        $this->assertStringContainsString('400,00', $csv);
        $this->assertStringContainsString('1950,00', $csv);
        $this->assertSame('rascunho', $rascunho->fresh()->premio_dados['status']);
        $this->assertDatabaseCount('desempenho_historicos', 0);
    }

    public function test_premiacao_exporta_todas_paginas_e_neutraliza_formulas(): void
    {
        for ($i = 0; $i < 23; $i++) {
            $avaliacao = $this->avaliacao(['observacoes' => 'Parecer fora do relatório']);
            $avaliacao->colaborador->update(['nome' => '=2+2']);
        }
        $f = ['tipo' => 'premiacao', 'mes' => 10, 'ano' => 2026, 'page' => 2];
        $this->assertCount(3, $this->get(route('relatorios.index', $f))->assertOk()->viewData('linhas'));
        $csv = $this->get(route('relatorios.index', [...$f, 'formato' => 'csv']))->assertOk()->streamedContent();
        $this->assertSame(23, substr_count($csv, "'=2+2"));
        $this->assertStringContainsString('19550,00', $csv);
        $this->assertCount(23, $this->get(route('relatorios.index', [...$f, 'formato' => 'imprimir']))->assertOk()->viewData('linhas'));
    }

    public function test_permissoes_em_todos_formatos(): void
    {
        $this->gerente->update(['perfil' => 'lider']);
        foreach (['tela', 'csv', 'imprimir', 'pdf'] as $formato) {
            $this->get(route('relatorios.index', ['tipo' => 'injetora', 'formato' => $formato]))->assertForbidden();
            $this->get(route('relatorios.index', ['tipo' => 'premiacao', 'formato' => $formato]))->assertForbidden();
        }
        $pessoa = Colaborador::create(['nome' => 'Líder produção', 'sigla' => 'LP', 'setor_id' => $this->setor->id, 'ativo' => true]);
        $pessoa->usuario_id = $this->gerente->id;
        $pessoa->save();
        foreach (['tela', 'csv', 'imprimir', 'pdf'] as $formato) {
            $this->get(route('relatorios.index', ['tipo' => 'injetora', 'formato' => $formato]))->assertForbidden();
        }
        $this->gerente->update(['perfil' => 'embalador']);
        foreach (['injetora', 'premiacao'] as $tipo) {
            foreach (['tela', 'csv', 'imprimir', 'pdf'] as $formato) {
                $this->get(route('relatorios.index', compact('tipo', 'formato')))->assertForbidden();
            }
        }
        $this->gerente->update(['perfil' => 'gerente', 'ativo' => false]);
        $this->get(route('relatorios.index', ['tipo' => 'premiacao']))->assertForbidden();
    }

    public function test_validacoes_mes_padrao_e_relatorios_vazios(): void
    {
        $this->get(route('relatorios.index', ['tipo' => 'premiacao']))->assertOk()->assertSee('Nenhum registro')->assertViewHas('filtros', fn ($f) => $f['mes'] === 10 && $f['ano'] === 2026);
        $this->get(route('relatorios.index', ['tipo' => 'injetora']))->assertOk()->assertSee('Nenhum registro');
        foreach ([['tipo' => 'injetora', 'inicio' => '2026-10-31', 'fim' => '2026-10-01'], ['tipo' => 'injetora', 'produto_id' => 999], ['tipo' => 'premiacao', 'mes' => 13], ['tipo' => 'premiacao', 'ano' => 1900], ['tipo' => 'premiacao', 'status' => 'outro'], ['tipo' => 'premiacao', 'colaborador_id' => 999]] as $f) {
            $this->get(route('relatorios.index', $f))->assertSessionHasErrors();
        }
    }

    public function test_filtro_premiacao_so_permite_producao_e_acabamento(): void
    {
        $acabamento = Setor::create(['nome' => 'Acabamento']);
        $embalagem = Setor::create(['nome' => 'Embalagem']);
        $f = ['tipo' => 'premiacao', 'mes' => 10, 'ano' => 2026];
        $this->get(route('relatorios.index', $f))->assertOk()
            ->assertViewHas('setores', fn ($setores) => $setores->pluck('id')->sort()->values()->all() === collect([$this->setor->id, $acabamento->id])->sort()->values()->all());
        $this->get(route('relatorios.index', [...$f, 'setor_id' => $acabamento->id]))->assertOk();
        $this->get(route('relatorios.index', [...$f, 'setor_id' => $this->setor->id]))->assertOk();
        $this->get(route('relatorios.index', [...$f, 'setor_id' => $embalagem->id]))->assertSessionHasErrors('setor_id');
    }
}
