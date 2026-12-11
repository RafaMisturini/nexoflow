<?php

namespace Tests\Feature;

use App\Models\Colaborador;
use App\Models\DesempenhoHistorico;
use App\Models\ProducaoInjetora;
use App\Models\Produto;
use App\Models\Setor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InjetoraLoteTest extends TestCase
{
    use RefreshDatabase { refreshDatabase as private refreshIsolatedDatabase; }

    public function refreshDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || config('database.connections.sqlite.url')) {
            throw new \LogicException('Use phpunit.xml: banco isolado obrigatório.');
        }
        $this->refreshIsolatedDatabase();
    }

    private User $gerente;

    private Produto $modelo;

    private Produto $outro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-01 15:00:00', 'America/Sao_Paulo'));
        $this->gerente = $this->usuario('gerente');
        $this->modelo = $this->produto('44');
        $this->outro = $this->produto('50');
        $this->actingAs($this->gerente);
    }

    private function usuario(string $perfil = 'lider', bool $ativo = true): User
    {
        return User::create(['name' => 'Pessoa '.uniqid(), 'email' => uniqid().'@example.com', 'password' => 'SenhaTeste123', 'perfil' => $perfil, 'ativo' => $ativo]);
    }

    private function produto(string $codigo, bool $ativo = true): Produto
    {
        return Produto::create(['codigo' => $codigo, 'nome' => 'Modelo de teste '.$codigo, 'tipo_produto' => 'cuba', 'valor_referencia' => 10, 'ativo' => $ativo]);
    }

    private function dados(array $quantidades): array
    {
        return ['data_producao' => '2026-10-20', 'quantidades' => $quantidades];
    }

    public function test_table_lists_active_models_and_loads_existing_daily_totals(): void
    {
        $inativo = $this->produto('INATIVO', false);
        $this->get(route('injetora.create'))->assertOk()->assertSee('quantidades['.$this->modelo->id.']', false)->assertSee('quantidades['.$this->outro->id.']', false)->assertDontSee($inativo->nome);
        $this->post(route('injetora.store'), $this->dados([$this->modelo->id => 15]))->assertSessionHasNoErrors();
        $this->get(route('injetora.create', ['data_producao' => '2026-10-20']))->assertOk()->assertDontSee('Já registrado por')->assertSee('Corrigir total')->assertViewHas('registrosDia', fn ($rows) => $rows->get($this->modelo->id)->quantidade === 15);
        $this->get(route('injetora.create', ['data_producao' => '2026-10-21']))->assertOk()->assertViewHas('registrosDia', fn ($rows) => $rows->isEmpty());
    }

    public function test_saves_multiple_models_zero_and_history_ignoring_blank_fields(): void
    {
        $terceiro = $this->produto('60');
        $this->post(route('injetora.store'), [...$this->dados([$this->modelo->id => '0', $this->outro->id => '25', $terceiro->id => '']), 'usuario_id' => 999, 'descricao_modelo' => 'Nome falso'])
            ->assertSessionHasNoErrors()->assertRedirect(route('injetora.index', ['dia' => 20, 'mes' => 10, 'ano' => 2026]));
        $this->assertDatabaseCount('producoes_injetora', 2);
        $this->assertDatabaseCount('desempenho_historicos', 2);
        $this->assertDatabaseHas('producoes_injetora', ['produto_id' => $this->modelo->id, 'quantidade' => 0, 'usuario_id' => $this->gerente->id, 'codigo_modelo' => '44', 'descricao_modelo' => $this->modelo->nome]);
        $this->assertDatabaseHas('producoes_injetora', ['produto_id' => $this->outro->id, 'quantidade' => 25]);
        $this->assertDatabaseMissing('producoes_injetora', ['produto_id' => $terceiro->id]);
        $this->get(route('injetora.index'))->assertOk()->assertViewHas('total', 25);
    }

    public function test_empty_batch_is_rejected_instead_of_creating_zero_for_every_model(): void
    {
        $this->post(route('injetora.store'), $this->dados([$this->modelo->id => '', $this->outro->id => null]))->assertSessionHasErrors('quantidades');
        $this->assertDatabaseCount('producoes_injetora', 0);
    }

    public function test_invalid_quantity_rejects_entire_batch_and_preserves_inputs(): void
    {
        foreach ([-1, 1.5, 4294967296, 'abc', [1]] as $invalido) {
            $this->from(route('injetora.create'))->post(route('injetora.store'), $this->dados([$this->modelo->id => 10, $this->outro->id => $invalido]))->assertSessionHasErrors('quantidades.'.$this->outro->id);
            $this->assertDatabaseCount('producoes_injetora', 0);
        }
        $this->get(route('injetora.create'))->assertOk()->assertSee('value="10"', false);
        $this->assertDatabaseCount('desempenho_historicos', 0);
    }

    public function test_duplicate_or_inactive_or_unknown_model_prevents_partial_save(): void
    {
        $this->post(route('injetora.store'), $this->dados([$this->modelo->id => 5]))->assertSessionHasNoErrors();
        $this->post(route('injetora.store'), $this->dados([$this->modelo->id => 9, $this->outro->id => 10]))->assertSessionHasErrors('quantidades.'.$this->modelo->id);
        $this->assertDatabaseCount('producoes_injetora', 1);
        $this->assertSame(5, ProducaoInjetora::sole()->quantidade);
        $inativo = $this->produto('INATIVO', false);
        foreach ([$inativo->id, 99999] as $id) {
            $this->post(route('injetora.store'), $this->dados([$id => 1, $this->outro->id => 10]))->assertSessionHasErrors('quantidades.'.$id);
            $this->assertDatabaseCount('producoes_injetora', 1);
        }
        $this->post(route('injetora.store'), $this->dados(['modelo-invalido' => 5]))->assertSessionHasErrors('quantidades');
    }

    public function test_future_date_and_sao_paulo_boundary_apply_to_whole_batch(): void
    {
        $this->travelTo(Carbon::parse('2026-11-02 01:30:00', 'UTC'));
        $this->post(route('injetora.store'), [...$this->dados([$this->modelo->id => 1]), 'data_producao' => '2026-11-02'])->assertSessionHasErrors('data_producao');
        $this->post(route('injetora.store'), [...$this->dados([$this->modelo->id => 1]), 'data_producao' => 'invalida'])->assertSessionHasErrors('data_producao');
        $this->get(route('injetora.create'))->assertOk();
        $this->post(route('injetora.store'), [...$this->dados([$this->modelo->id => 1]), 'data_producao' => '2026-11-01'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('producoes_injetora', 1);
    }

    public function test_automatic_permissions_also_apply_to_batch_submission(): void
    {
        $lider = $this->usuario();
        $colaborador = Colaborador::create(['nome' => 'Líder de teste', 'sigla' => uniqid(), 'ativo' => true, 'setor_id' => Setor::create(['nome' => 'Produção'])->id]);
        $colaborador->usuario_id = $lider->id;
        $colaborador->save();
        $this->actingAs($lider)->post(route('injetora.store'), $this->dados([$this->modelo->id => 12]))
            ->assertSessionHasNoErrors()->assertRedirect(route('injetora.create', ['data_producao' => '2026-10-20']));
        $this->get(route('injetora.create', ['data_producao' => '2026-10-20']))->assertOk()
            ->assertSee('Registrar produção da injetora')->assertSee('Ver já lançados (1)')->assertSee('Corrigir total');
        $this->assertSame($lider->id, ProducaoInjetora::sole()->usuario_id);
        $colaborador->update(['ativo' => false]);
        $this->post(route('injetora.store'), $this->dados([$this->outro->id => 15]))->assertForbidden();
        $this->actingAs($this->usuario('embalador'))->post(route('injetora.store'), $this->dados([$this->outro->id => 15]))->assertForbidden();
        $this->actingAs($this->usuario('gerente', false))->post(route('injetora.store'), $this->dados([$this->outro->id => 15]))->assertForbidden();
    }

    public function test_failure_in_second_audit_rolls_back_every_item(): void
    {
        $contador = 0;
        DesempenhoHistorico::creating(function () use (&$contador) {
            if (++$contador === 2) {
                throw new \RuntimeException('Falha simulada na segunda auditoria');
            }
        });
        try {
            $this->post(route('injetora.store'), $this->dados([$this->modelo->id => 1, $this->outro->id => 2]))->assertStatus(500);
            $this->assertDatabaseCount('producoes_injetora', 0);
            $this->assertDatabaseCount('desempenho_historicos', 0);
        } finally {
            DesempenhoHistorico::flushEventListeners();
        }
    }
}
