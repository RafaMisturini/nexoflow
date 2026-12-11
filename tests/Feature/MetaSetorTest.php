<?php

namespace Tests\Feature;

use App\Models\Colaborador;
use App\Models\MetaSetor;
use App\Models\DesempenhoHistorico;
use App\Models\Pontuacao;
use App\Models\Producao;
use App\Models\Setor;
use App\Models\User;
use App\Services\PremiacaoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetaSetorTest extends TestCase
{
    use RefreshDatabase;

    private User $gerente;

    private Setor $setor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-03 12:00:00', 'America/Sao_Paulo'));
        $this->gerente = User::factory()->create(['perfil' => 'gerente', 'ativo' => true]);
        $this->setor = Setor::create(['nome' => 'Acabamento']);
        $this->actingAs($this->gerente);
    }

    private function dados(array $alteracoes = []): array
    {
        return [...['setor_id' => $this->setor->id, 'tipo_produto' => 'cuba', 'meta_diaria' => '50', 'inicio' => '2026-10-01', 'justificativa' => 'Meta comum conferida para o setor.', 'mes' => 10, 'ano' => 2026], ...$alteracoes];
    }

    public function test_meta_exige_pecas_inteiras_e_observacao_opcional(): void
    {
        $this->post(route('metas.setor.store'), $this->dados(['meta_diaria' => '50.5']))->assertSessionHasErrors('meta_diaria');
        $this->assertDatabaseCount('metas_setor', 0);
        $dados = $this->dados(['meta_diaria' => 50]);
        unset($dados['justificativa']);
        $this->post(route('metas.setor.store'), $dados)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('metas_setor', ['meta_diaria' => 50, 'justificativa' => '']);
        $this->assertSame(1, DesempenhoHistorico::where('tipo', 'meta_setor')->count());
    }

    private function produzir(string $tipo = 'cuba', int $quantidade = 50, ?Setor $setor = null): Colaborador
    {
        $pessoa = Colaborador::create(['nome' => 'Pessoa '.uniqid(), 'sigla' => uniqid(), 'setor_id' => ($setor ?? $this->setor)->id, 'ativo' => true]);
        Producao::create(['colaborador_id' => $pessoa->id, 'usuario_id' => $this->gerente->id, 'tipo_produto' => $tipo, 'quantidade' => $quantidade, 'dias_equivalentes' => '1.0', 'data_producao' => '2026-10-01']);

        return $pessoa;
    }

    public function test_mesma_meta_por_tipo_atende_todos_inclusive_novos_colaboradores(): void
    {
        $this->travelTo(Carbon::parse('2026-09-30 23:00:00', 'America/Sao_Paulo'));
        $a = $this->produzir();
        $b = $this->produzir();
        $this->post(route('metas.setor.store'), $this->dados())->assertSessionHasNoErrors()
            ->assertRedirect(route('metas.index', ['setor_id' => $this->setor->id, 'mes' => 10, 'ano' => 2026, 'aba' => 'metas']));
        $this->post(route('metas.setor.store'), $this->dados(['tipo_produto' => 'tampo', 'meta_diaria' => 60]))->assertSessionHasNoErrors();
        $c = $this->produzir();
        $tampo = $this->produzir('tampo', 60);
        $servico = app(PremiacaoService::class);
        foreach ([$a, $b, $c] as $pessoa) {
            $calculo = $servico->calcular($pessoa->id, 10, 2026);
            $this->assertEquals(50, $calculo['meta']);
            $this->assertEquals(100, $calculo['atingimento']);
            $this->assertSame(30, $calculo['pontos_metas']);
            $this->assertNotNull($calculo['evidencias'][0]['meta_setor_id']);
        }
        $this->assertEquals(60, $servico->calcular($tampo->id, 10, 2026)['meta']);
        $outro = $this->produzir(setor: Setor::create(['nome' => 'Produção']));
        $this->assertNull($servico->calcular($outro->id, 10, 2026)['atingimento']);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('colaborador_produto_vigencias'));
        $this->assertDatabaseCount('metas_setor', 2);
        $this->assertSame(2, DesempenhoHistorico::where('tipo', 'meta_setor')->count());
    }

    public function test_vigencias_do_setor_preservam_datas_e_metas_de_cada_periodo(): void
    {
        $pessoa = $this->produzir(quantidade: 100);
        MetaSetor::create(['setor_id' => $pessoa->setor_id, 'usuario_id' => $this->gerente->id, 'tipo_produto' => 'cuba', 'meta_diaria' => 100, 'inicio' => '2026-09-01', 'justificativa' => 'Meta individual anterior preservada.']);
        \App\Models\MetaSetor::create([...$this->dados(['inicio' => '2026-10-02']), 'usuario_id' => $this->gerente->id]);
        \App\Models\MetaSetor::create([...$this->dados(['inicio' => '2026-10-03', 'meta_diaria' => 60]), 'usuario_id' => $this->gerente->id]);
        foreach (['2026-10-02', '2026-10-03'] as $dia) {
            Producao::create(['colaborador_id' => $pessoa->id, 'usuario_id' => $this->gerente->id, 'tipo_produto' => 'cuba', 'quantidade' => 50, 'dias_equivalentes' => '1.0', 'data_producao' => $dia]);
        }
        $calculo = app(PremiacaoService::class)->calcular($pessoa->id, 10, 2026);
        $this->assertEquals(210, $calculo['meta']);
        $this->assertEquals(['100.00', '50.00', '60.00'], array_column($calculo['evidencias'], 'meta_diaria'));
        $this->post(route('metas.setor.store'), $this->dados(['inicio' => '2026-10-03']))->assertSessionHasNoErrors();
        $this->assertSame('2026-12-01', \App\Models\MetaSetor::where('setor_id', $this->setor->id)->latest('inicio')->firstOrFail()->inicio->toDateString());
        $this->post(route('metas.setor.store'), $this->dados(['inicio' => '2026-09-30']))->assertSessionHasErrors('inicio');
        $this->assertDatabaseCount('metas_setor', 4);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('colaborador_produto_vigencias'));
    }

    public function test_aprovacoes_sao_preservadas_e_bloqueiam_metas_retroativas(): void
    {
        $pessoa = $this->produzir();
        $aprovada = Pontuacao::create(['colaborador_id' => $pessoa->id, 'usuario_id' => $this->gerente->id, 'mes' => 10, 'ano' => 2026, 'pontuacao' => 100, 'premio_dados' => ['status' => 'aprovado', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'valor_centavos' => 100000]]);
        $antes = $aprovada->fresh()->getRawOriginal();
        $this->travelTo(Carbon::parse('2026-09-30 23:00:00', 'America/Sao_Paulo'));
        $this->post(route('metas.setor.store'), $this->dados())->assertSessionHasErrors('inicio');
        $this->assertDatabaseCount('metas_setor', 0);
        $this->travelTo(Carbon::parse('2026-10-15 12:00:00', 'America/Sao_Paulo'));
        $this->post(route('metas.setor.store'), $this->dados())->assertSessionHasNoErrors();
        $this->assertSame($antes, $aprovada->fresh()->getRawOriginal());
    }

    public function test_permissoes_validacoes_e_tela_por_setor(): void
    {
        foreach ([['meta_diaria' => 0], ['tipo_produto' => 'outro'], ['justificativa' => str_repeat('a', 501)]] as $dados) {
            $this->post(route('metas.setor.store'), $this->dados($dados))->assertSessionHasErrors(array_key_first($dados));
        }
        $this->get(route('metas.index', ['aba' => 'metas', 'setor_id' => $this->setor->id, 'mes' => 10, 'ano' => 2026]))
            ->assertOk()->assertSee('Salvar meta para o setor')->assertSee('igual para todos no setor');
        foreach (['lider', 'embalador'] as $perfil) {
            $this->actingAs(User::factory()->create(['perfil' => $perfil, 'ativo' => true]));
            $this->post(route('metas.setor.store'), $this->dados())->assertForbidden();
        }
        $this->gerente->update(['ativo' => false]);
        $this->actingAs($this->gerente)->post(route('metas.setor.store'), $this->dados())->assertForbidden();
        $this->assertDatabaseCount('metas_setor', 0);
    }
}
