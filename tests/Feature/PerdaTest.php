<?php

namespace Tests\Feature;

use App\Models\Perda;
use App\Models\PerdaCorrecao;
use App\Models\Produto;
use App\Models\Setor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerdaTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $perfil = 'gerente', bool $ativo = true): User
    {
        return User::create(['name' => 'Pessoa '.uniqid(), 'email' => uniqid().'@example.com', 'password' => 'password', 'perfil' => $perfil, 'ativo' => $ativo]);
    }

    private function dados(string $preco = '12.34'): array
    {
        $produto = Produto::create(['codigo' => uniqid(), 'nome' => 'Cuba teste', 'tipo_produto' => 'cuba', 'valor_referencia' => $preco, 'ativo' => true]);
        $setor = Setor::create(['nome' => 'Acabamento']);

        return ['produto_id' => $produto->id, 'setor_id' => $setor->id, 'quantidade' => 3, 'motivo' => 'Trincada', 'data_perda' => today('America/Sao_Paulo')->format('Y-m-d')];
    }

    private function perda(?User $autor = null, string $preco = '12.34'): Perda
    {
        $autor ??= $this->usuario('lider');
        $this->actingAs($autor)->post(route('perdas.store'), $this->dados($preco))->assertSessionHasNoErrors();

        return Perda::latest('id')->firstOrFail();
    }

    private function correcao(Perda $perda, array $alteracoes = []): array
    {
        $versao = $this->get(route('perdas.edit', $perda))->assertOk()->viewData('versao');

        return [...$perda->only(['produto_id', 'setor_id', 'quantidade', 'motivo']),
            'data_perda' => $perda->data_perda->format('Y-m-d'), 'versao' => $versao,
            'justificativa' => 'Conferência do lançamento original', ...$alteracoes];
    }

    public function test_embalador_registra_apenas_avaria_na_embalagem(): void
    {
        $usuario = $this->usuario('embalador');
        $dados = $this->dados();
        $embalagem = Setor::create(['nome' => 'Embalagem']);
        $this->actingAs($usuario)->get(route('perdas.create'))->assertOk();
        $this->post(route('perdas.store'), $dados)->assertSessionHasErrors('setor_id');
        $dados['setor_id'] = $embalagem->id;
        $this->post(route('perdas.store'), $dados)->assertSessionHasNoErrors();
        $perda = Perda::sole();
        $this->assertSame($usuario->id, $perda->usuario_id);
        $this->get(route('perdas.show', $perda))->assertOk();
        $this->get(route('perdas.edit', $perda))->assertForbidden();
        $this->get(route('perdas.index'))->assertOk()->assertViewHas('perdas', fn ($itens) => $itens->count() === 1);
        $this->actingAs($this->usuario('embalador'))->get(route('perdas.show', $perda))->assertForbidden();
        $this->get(route('perdas.index'))->assertOk()
            ->assertViewHas('perdas', fn ($itens) => $itens->isEmpty())
            ->assertViewHas('totais', fn ($totais) => (int) $totais->quantidade === 0);
        $this->get(route('perdas.painel'))->assertForbidden();
        $this->get(route('perdas.create'))->assertOk()->assertSee('Ver lançamentos');
    }

    public function test_manager_and_leader_register_with_server_calculated_values(): void
    {
        foreach (['gerente', 'lider'] as $perfil) {
            $user = $this->usuario($perfil);
            $dados = $this->dados('0.29');
            $this->actingAs($user)->get(route('perdas.create'))->assertOk();
            $this->post(route('perdas.store'), [...$dados, 'usuario_id' => 9999, 'valor_unitario_registrado' => '1.00', 'valor_total' => '1.00'])
                ->assertSessionHasNoErrors()->assertRedirect();
            $perda = Perda::latest('id')->firstOrFail();
            $this->assertSame($user->id, $perda->usuario_id);
            $this->assertSame('0.29', $perda->valor_unitario_registrado);
            $this->assertSame('0.87', $perda->valor_total);
            $this->get(route('perdas.show', $perda))->assertOk()->assertSee('0,87');
            $this->get(route('perdas.index'))->assertOk()->assertSee(Produto::findOrFail($dados['produto_id'])->codigo);
        }
    }

    public function test_foto_da_perda_exige_permissao_e_aceita_apenas_imagem(): void
    {
        Storage::fake('local');
        $dados = $this->dados();
        $this->actingAs($this->usuario('lider'))->post(route('perdas.store'), [
            ...$dados, 'foto' => UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('foto');
        $imagem = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1sAAAAASUVORK5CYII=');
        $this->post(route('perdas.store'), [...$dados, 'foto' => UploadedFile::fake()->createWithContent('perda.png', $imagem)])
            ->assertSessionHasNoErrors();
        $perda = Perda::sole();
        Storage::disk('local')->assertExists($perda->foto);
        $this->get(route('perdas.show', $perda))->assertOk()->assertSee('Foto da perda');
        $this->get(route('perdas.foto', $perda))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->usuario('embalador'))->get(route('perdas.foto', $perda))->assertForbidden();
    }

    public function test_motivos_fixos_e_preservacao_de_motivo_anterior(): void
    {
        $this->actingAs($this->usuario());
        $dados = $this->dados();
        $tela = $this->get(route('perdas.create'))->assertOk()->assertSee('<select id="motivo"', false)->assertDontSee('<textarea id="motivo"', false);
        foreach (Perda::MOTIVOS as $motivo) {
            $tela->assertSee($motivo);
            $this->post(route('perdas.store'), [...$dados, 'motivo' => $motivo])->assertSessionHasNoErrors();
        }
        $this->post(route('perdas.store'), [...$dados, 'motivo' => 'Outro motivo digitado'])->assertSessionHasErrors('motivo');
        $perda = Perda::latest('id')->firstOrFail();
        $perda->update(['motivo' => 'Motivo anterior personalizado']);
        $this->get(route('perdas.edit', $perda))->assertOk()->assertSee('Motivo anterior personalizado (registro anterior)');
        $this->put(route('perdas.update', $perda), $this->correcao($perda, ['quantidade' => 4]))->assertSessionHasNoErrors();
        $this->assertSame('Motivo anterior personalizado', $perda->fresh()->motivo);
        $this->post(route('perdas.store'), [...$dados, 'motivo' => 'Motivo anterior personalizado'])->assertSessionHasErrors('motivo');
        $this->put(route('perdas.update', $perda), $this->correcao($perda, ['motivo' => 'Quebrada']))->assertSessionHasNoErrors();
        $this->assertSame('Quebrada', $perda->fresh()->motivo);
        $this->assertSame('Motivo anterior personalizado', $perda->correcoes()->latest('id')->first()->antes['motivo']);
        $this->put(route('perdas.update', $perda), $this->correcao($perda, ['motivo' => 'Motivo anterior personalizado']))->assertSessionHasErrors('motivo');
    }

    public function test_permissions_and_guest_protection_cover_all_routes(): void
    {
        $perda = $this->perda();
        auth()->logout();
        $this->get(route('perdas.index'))->assertRedirect(route('login'));
        $this->post(route('perdas.store'), [])->assertRedirect(route('login'));
        foreach ([['gerente', false], ['lider', false]] as [$perfil, $ativo]) {
            $this->actingAs($this->usuario($perfil, $ativo));
            foreach (['index', 'create', 'show', 'edit'] as $action) {
                $this->get(route('perdas.'.$action, in_array($action, ['show', 'edit']) ? $perda : []))->assertForbidden();
            }
            $this->post(route('perdas.store'), [])->assertForbidden();
            $this->put(route('perdas.update', $perda), [])->assertForbidden();
        }
        $this->actingAs($this->usuario('lider'))->get(route('perdas.edit', $perda))->assertForbidden();
        $this->put(route('perdas.update', $perda), [])->assertForbidden();
        $this->get(route('perdas.show', $perda))->assertOk()->assertDontSee('Corrigir registro');
        $this->assertDatabaseCount('perda_correcoes', 0);
    }

    public function test_lider_corrige_apenas_perdas_proprias_com_justificativa_e_historico(): void
    {
        $lider = $this->usuario('lider');
        $perda = $this->perda($lider);
        $this->get(route('perdas.show', $perda))->assertOk()->assertSee('Corrigir registro');
        $dados = $this->correcao($perda, ['quantidade' => 5]);
        $this->put(route('perdas.update', $perda), [...$dados, 'justificativa' => ''])
            ->assertSessionHasErrors('justificativa');
        $this->assertSame(3, $perda->fresh()->quantidade);
        $this->put(route('perdas.update', $perda), $dados)->assertSessionHasNoErrors()
            ->assertRedirect(route('perdas.show', $perda));
        $this->assertSame(5, $perda->fresh()->quantidade);
        $this->assertSame($lider->id, $perda->fresh()->usuario_id);
        $historico = $perda->correcoes()->sole();
        $this->assertSame($lider->id, $historico->usuario_id);
        $this->assertSame($dados['justificativa'], $historico->justificativa);
        $this->assertSame(3, $historico->antes['quantidade']);
        $this->assertSame(5, $historico->depois['quantidade']);
        $this->get(route('perdas.show', $perda))->assertOk()->assertDontSee('Histórico de correções')
            ->assertDontSee($dados['justificativa'])->assertViewHas('correcoes', fn ($correcoes) => $correcoes->isEmpty());
        $this->actingAs($this->usuario('gerente'))->get(route('perdas.show', $perda))->assertOk()
            ->assertSee('Histórico de correções')->assertSee($dados['justificativa']);
        $this->actingAs($this->usuario('lider'))->get(route('perdas.edit', $perda))->assertForbidden();
        $this->put(route('perdas.update', $perda), $dados)->assertForbidden();
        $lider->update(['ativo' => false]);
        $this->actingAs($lider)->get(route('perdas.edit', $perda))->assertForbidden();
        $this->put(route('perdas.update', $perda), $dados)->assertForbidden();
        $this->assertDatabaseCount('perda_correcoes', 1);
    }

    public function test_correction_preserves_author_and_historical_price_and_records_audit(): void
    {
        $perda = $this->perda();
        $autor = $perda->usuario_id;
        $perda->produto->update(['valor_referencia' => '99.99']);
        $gerente = $this->usuario();
        $this->actingAs($gerente);
        $dados = $this->correcao($perda, ['quantidade' => 5, 'usuario_id' => $gerente->id, 'valor_total' => '0.01']);
        $this->put(route('perdas.update', $perda), $dados)->assertSessionHasNoErrors()->assertRedirect(route('perdas.show', $perda));
        $perda->refresh();
        $this->assertSame($autor, $perda->usuario_id);
        $this->assertSame('12.34', $perda->valor_unitario_registrado);
        $this->assertSame('61.70', $perda->valor_total);
        $audit = $perda->correcoes()->sole();
        $this->assertSame($gerente->id, $audit->usuario_id);
        $this->assertSame(3, $audit->antes['quantidade']);
        $this->assertSame(5, $audit->depois['quantidade']);
        $this->assertSame('37.02', $audit->antes['valor_total']);
        $this->assertSame('61.70', $audit->depois['valor_total']);
        $this->get(route('perdas.show', $perda))->assertOk()->assertSee($dados['justificativa'])->assertSee($gerente->name);
    }

    public function test_switching_product_uses_new_price_and_keeps_old_price_in_audit(): void
    {
        $perda = $this->perda();
        $novo = $this->dados('10.01');
        $this->actingAs($this->usuario());
        $this->put(route('perdas.update', $perda), $this->correcao($perda, ['produto_id' => $novo['produto_id']]))->assertSessionHasNoErrors();
        $this->assertSame('30.03', $perda->fresh()->valor_total);
        $audit = $perda->correcoes()->sole();
        $this->assertSame('12.34', $audit->antes['valor_unitario_registrado']);
        $this->assertSame('10.01', $audit->depois['valor_unitario_registrado']);
    }

    public function test_data_da_perda_respeita_dia_de_sao_paulo_na_criacao_e_correcao(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-18 00:30:00', 'UTC'));
        $dados = $this->dados();
        $this->actingAs($this->usuario())->get(route('perdas.create'))->assertOk()
            ->assertSee('max="2026-11-17"', false)->assertSee('value="2026-11-17"', false);
        $this->post(route('perdas.store'), [...$dados, 'data_perda' => '2026-11-18'])
            ->assertSessionHasErrors('data_perda');
        $this->assertDatabaseCount('perdas', 0);
        $this->post(route('perdas.store'), [...$dados, 'data_perda' => '2026-11-17'])
            ->assertSessionHasNoErrors();
        $perda = Perda::sole();
        $this->put(route('perdas.update', $perda), $this->correcao($perda, ['data_perda' => '2026-11-18']))
            ->assertSessionHasErrors('data_perda');
        $this->assertSame('2026-11-17', $perda->fresh()->data_perda->format('Y-m-d'));
        $this->assertDatabaseCount('perda_correcoes', 0);
    }

    public function test_invalid_input_and_required_fields_do_not_persist(): void
    {
        $dados = $this->dados();
        $this->actingAs($this->usuario());
        foreach (['produto_id' => [9999, 'abc'], 'setor_id' => [9999, 'abc'], 'quantidade' => [0, -1, '1.5', 4294967296],
            'motivo' => [' ', str_repeat('a', 256)], 'data_perda' => ['invalida', '2026-02-30', today('America/Sao_Paulo')->addDay()->format('Y-m-d')]] as $campo => $valores) {
            foreach ($valores as $valor) {
                $this->post(route('perdas.store'), [...$dados, $campo => $valor])->assertSessionHasErrors($campo);
            }
        }
        $this->post(route('perdas.store'), [])->assertSessionHasErrors(['produto_id', 'setor_id', 'quantidade', 'motivo', 'data_perda']);
        $this->assertDatabaseCount('perdas', 0);
    }

    public function test_inactive_product_only_allowed_when_preserving_original_record(): void
    {
        $perda = $this->perda();
        $perda->produto->update(['ativo' => false]);
        $this->actingAs($this->usuario());
        $this->post(route('perdas.store'), [...$this->dados(), 'produto_id' => $perda->produto_id])->assertSessionHasErrors('produto_id');
        $this->put(route('perdas.update', $perda), $this->correcao($perda, ['quantidade' => 4]))->assertSessionHasNoErrors();
        $novo = $this->dados();
        Produto::findOrFail($novo['produto_id'])->update(['ativo' => false]);
        $this->put(route('perdas.update', $perda), $this->correcao($perda->fresh(), ['produto_id' => $novo['produto_id']]))->assertSessionHasErrors('produto_id');
    }

    public function test_money_limit_and_zero_priced_product(): void
    {
        $dados = $this->dados('99999999.99');
        $this->actingAs($this->usuario());
        $this->post(route('perdas.store'), [...$dados, 'quantidade' => 101])->assertSessionHasErrors('quantidade');
        $this->post(route('perdas.store'), [...$dados, 'quantidade' => 100])->assertSessionHasNoErrors();
        $this->assertSame('9999999999.00', Perda::firstOrFail()->valor_total);
        $this->post(route('perdas.store'), $this->dados('0.00'))->assertSessionHasNoErrors();
        $this->assertSame('0.00', Perda::latest('id')->firstOrFail()->valor_total);
    }

    public function test_justification_stale_version_and_no_op_are_rejected(): void
    {
        $perda = $this->perda();
        $this->actingAs($this->usuario());
        $dados = $this->correcao($perda, ['quantidade' => 4]);
        $this->put(route('perdas.update', $perda), [...$dados, 'justificativa' => ''])->assertSessionHasErrors('justificativa');
        $this->put(route('perdas.update', $perda), [...$dados, 'versao' => ''])->assertSessionHasErrors('versao');
        $this->put(route('perdas.update', $perda), $this->correcao($perda))->assertSessionHasErrors('justificativa');
        $this->assertDatabaseCount('perda_correcoes', 0);
        $this->put(route('perdas.update', $perda), $dados)->assertSessionHasNoErrors();
        $this->put(route('perdas.update', $perda), [...$dados, 'quantidade' => 5])->assertSessionHasErrors('versao');
        $this->assertSame(4, $perda->fresh()->quantidade);
        $this->assertDatabaseCount('perda_correcoes', 1);
    }

    public function test_filters_and_totals_apply_across_pages_and_include_inactive_products(): void
    {
        $dados = $this->dados('0.29');
        $autor = $this->usuario();
        for ($i = 0; $i < 16; $i++) {
            Perda::create([...$dados, 'usuario_id' => $autor->id, 'valor_unitario_registrado' => '0.29', 'valor_total' => '0.87']);
        }
        $this->perda();
        Produto::findOrFail($dados['produto_id'])->update(['ativo' => false, 'valor_referencia' => '200.00']);
        $this->actingAs($autor);
        $filtros = ['inicio' => $dados['data_perda'], 'fim' => $dados['data_perda'], 'produto_id' => $dados['produto_id'], 'setor_id' => $dados['setor_id']];
        $resposta = $this->get(route('perdas.index', $filtros))->assertOk()->assertSee('inativo');
        $this->assertSame(16, $resposta->viewData('perdas')->total());
        $this->assertEquals(48, $resposta->viewData('totais')->quantidade);
        $this->assertEqualsWithDelta(13.92, $resposta->viewData('totais')->prejuizo, 0.001);
        $this->assertStringContainsString('produto_id=', $resposta->viewData('perdas')->nextPageUrl());
        $this->get(route('perdas.index', [...$filtros, 'page' => 2]))->assertOk()->assertViewHas('perdas', fn ($rows) => $rows->count() === 1);
        foreach (['inicio', 'fim', 'produto_id', 'setor_id'] as $campo) {
            $this->get(route('perdas.index', [$campo => $filtros[$campo]]))->assertOk();
        }
        $this->get(route('perdas.index', ['fim' => today('America/Sao_Paulo')->subDay()->format('Y-m-d')]))->assertOk()->assertViewHas('totais', fn ($totais) => (int) $totais->quantidade === 0);
    }

    public function test_invalid_filters_empty_forms_and_missing_records(): void
    {
        $this->actingAs($this->usuario());
        $this->get(route('perdas.index'))->assertOk()->assertSee('Nenhuma perda encontrada');
        $this->get(route('perdas.create'))->assertOk()->assertSee('Cadastre uma referência ativa e um setor');
        foreach (['inicio' => 'abc', 'fim' => 'abc', 'produto_id' => 9999, 'setor_id' => 9999] as $campo => $valor) {
            $this->from(route('perdas.index'))->get(route('perdas.index', [$campo => $valor]))->assertSessionHasErrors($campo);
        }
        $this->get(route('perdas.index', ['inicio' => '2026-10-10', 'fim' => '2026-10-09']))->assertSessionHasErrors('fim');
        $this->get(route('perdas.show', 9999))->assertNotFound();
        $this->get(route('perdas.edit', 9999))->assertNotFound();
    }

    public function test_failed_audit_rolls_back_correction(): void
    {
        $perda = $this->perda();
        $this->actingAs($this->usuario());
        $dados = $this->correcao($perda, ['quantidade' => 9]);
        PerdaCorrecao::creating(fn () => throw new \RuntimeException('Audit failure'));
        try {
            $this->put(route('perdas.update', $perda), $dados)->assertStatus(500);
            $this->assertSame(3, $perda->fresh()->quantidade);
            $this->assertDatabaseCount('perda_correcoes', 0);
        } finally {
            PerdaCorrecao::flushEventListeners();
        }
    }
}
